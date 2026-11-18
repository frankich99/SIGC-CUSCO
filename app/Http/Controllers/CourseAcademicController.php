<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\Enrollment;
use App\Services\AttendanceQrService;
use App\Services\AttendanceService;
use App\Services\CertificateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class CourseAcademicController extends Controller
{
    /**
     * Registrar asistencia de una sesión individual (escaneo QR o ingreso manual).
     */
    public function recordSessionAttendance(Request $request, Course $course, int $session, AttendanceService $attendanceService): RedirectResponse|JsonResponse
    {
        $this->authorizeStaff($course);

        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:50'],
            'status' => ['nullable', 'string', 'in:presente,tardanza,falta'],
            'method' => ['nullable', 'string', 'in:qr_proyeccion,manual,offline_sync'],
        ], [
            'identifier.required' => 'Debe ingresar el DNI o código de credencial del participante.',
        ]);

        $totalSessions = max(1, (int) ($course->total_sessions ?: 4));
        if ($session < 1 || $session > $totalSessions) {
            throw ValidationException::withMessages([
                'session' => "El número de sesión debe estar entre 1 y {$totalSessions}.",
            ]);
        }

        $identifier = trim($validated['identifier']);
        $enrollment = Enrollment::query()
            ->where('course_id', $course->id)
            ->where(function ($query) use ($identifier): void {
                $query->where('dni', $identifier)
                    ->orWhere('credential_code', $identifier);
            })
            ->first();

        if (! $enrollment) {
            $message = "No se encontró ningún participante inscrito con DNI o credencial '{$identifier}' en este curso.";

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 404);
            }

            throw ValidationException::withMessages(['identifier' => $message]);
        }

        $record = $attendanceService->record(
            $course,
            $enrollment,
            $session,
            $validated['status'] ?? 'presente',
            $validated['method'] ?? 'manual',
            Auth::id(),
        );

        if ($record === null) {
            $message = "Tu asistencia a la sesión {$session} ya fue registrada previamente para {$enrollment->full_name}.";

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'already_recorded' => true,
                    'message' => $message,
                ], 422);
            }

            return back()->with('error', $message);
        }

        $enrollment->refresh();
        $successMsg = "Asistencia registrada: sesión {$session} para {$enrollment->full_name}.";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $successMsg,
                'participant' => [
                    'id' => $enrollment->id,
                    'full_name' => $enrollment->full_name,
                    'dni' => $enrollment->dni,
                    'attended_sessions' => $enrollment->attended_sessions,
                ],
            ]);
        }

        return back()->with('success', $successMsg);
    }

    /**
     * Generate a short-lived, signed QR URL for participant self-attendance.
     */
    public function sessionQr(Course $course, int $session, AttendanceQrService $attendanceQrService): JsonResponse
    {
        $this->authorizeStaff($course);

        $totalSessions = max(1, (int) ($course->total_sessions ?: 4));
        if ($session < 1 || $session > $totalSessions) {
            throw ValidationException::withMessages([
                'session' => "El número de sesión debe estar entre 1 y {$totalSessions}.",
            ]);
        }

        return response()->json($attendanceQrService->forSession($course, $session));
    }

    public function syncOfflineAttendance(Request $request, Course $course, AttendanceService $attendanceService): JsonResponse
    {
        $this->authorizeStaff($course);
        $attendanceService->assertCourseOpen($course);

        $totalSessions = max(1, (int) ($course->total_sessions ?: 4));
        $validated = $request->validate([
            'items' => ['required', 'array', 'max:500'],
            'items.*.identifier' => ['required', 'string', 'max:50'],
            'items.*.session_number' => ['required', 'integer', 'min:1', 'max:'.$totalSessions],
            'items.*.status' => ['nullable', 'string', 'in:presente,tardanza,falta'],
            'items.*.recorded_at' => ['nullable', 'date'],
        ]);

        $syncedCount = 0;
        $skippedCount = 0;

        foreach ($validated['items'] as $item) {
            $identifier = trim($item['identifier']);
            $session = (int) $item['session_number'];

            $enrollment = Enrollment::query()
                ->where('course_id', $course->id)
                ->where(function ($query) use ($identifier): void {
                    $query->where('dni', $identifier)
                        ->orWhere('credential_code', $identifier);
                })
                ->first();

            if (! $enrollment) {
                $skippedCount++;

                continue;
            }

            $record = $attendanceService->record(
                $course,
                $enrollment,
                $session,
                $item['status'] ?? 'presente',
                'offline_sync',
                Auth::id(),
                now(),
            );

            if ($record === null) {
                $skippedCount++;

                continue;
            }

            $syncedCount++;
        }

        return response()->json([
            'success' => true,
            'synced' => $syncedCount,
            'skipped' => $skippedCount,
            'message' => "Sincronización finalizada: {$syncedCount} asistencias registradas con éxito.",
        ]);
    }

    /**
     * Cierre oficial e irreversible del acta de notas y calificaciones (SIGC-5).
     * Aplica la regla académica UNSAAC: Asistencia >= 75% Y Nota >= 11.
     */
    public function closeActa(Course $course): RedirectResponse
    {
        $this->authorizeStaff($course);

        $closed = DB::transaction(function () use ($course): bool {
            $lockedCourse = Course::query()
                ->whereKey($course->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedCourse->isActaClosed()) {
                return false;
            }

            $minAttendance = $lockedCourse->min_attendance_percentage ?: 75;
            $totalSessions = max(1, (int) ($lockedCourse->total_sessions ?: 4));
            $enrollments = $lockedCourse->enrollments()
                ->with('attendanceRecords')
                ->where('status', '!=', 'cancelado')
                ->lockForUpdate()
                ->get();

            foreach ($enrollments as $enrollment) {
                $attendedCount = $enrollment->attendanceRecords
                    ->whereIn('status', ['presente', 'tardanza'])
                    ->count();
                $attendancePercentage = round(($attendedCount / $totalSessions) * 100, 1);
                $grade = $enrollment->final_grade !== null ? (float) $enrollment->final_grade : 0.0;

                $enrollment->update([
                    'attended_sessions' => $attendedCount,
                    'status' => $attendancePercentage >= $minAttendance && $grade >= 11.0
                        ? 'aprobado'
                        : 'reprobado',
                ]);
            }

            $lockedCourse->update([
                'acta_closed_at' => now(),
                'acta_closed_by' => Auth::id(),
                'status' => 'concluido',
            ]);

            return true;
        });

        if (! $closed) {
            return back()->with('error', 'El acta oficial de este curso ya fue cerrada anteriormente.');
        }

        return back()->with('success', '¡Acta oficial del curso cerrada exitosamente! Se recalcularon las asistencias y condiciones finales de todos los participantes.');
    }

    /**
     * Reabrir o reactivar acta oficial de notas para correcciones o modificaciones.
     */
    public function reopenActa(Course $course): RedirectResponse
    {
        $this->authorizeAdmin($course);

        if (! $course->isActaClosed()) {
            return back()->with('error', 'El acta oficial del curso ya se encuentra abierta para edición.');
        }

        $course->update([
            'acta_closed_at' => null,
            'acta_closed_by' => null,
            'status' => 'en_curso',
        ]);

        return back()->with('success', '¡Acta oficial reactivada exitosamente! Ahora se encuentra en modo edición para realizar correcciones autorizadas.');
    }

    /**
     * Emisión en lote de certificados digitales oficiales para aprobados (SIGC-6).
     * Genera código oficial y firma criptográfica SHA-256 única e inalterable.
     */
    public function bulkIssueCertificates(Course $course): RedirectResponse
    {
        $this->authorizeStaff($course);

        $issuedCount = DB::transaction(function () use ($course): int {
            $lockedCourse = Course::query()
                ->whereKey($course->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedCourse->isActaClosed()) {
                throw ValidationException::withMessages([
                    'certificate' => 'El acta debe estar cerrada oficialmente antes de emitir los certificados.',
                ]);
            }

            $approvedEnrollments = $lockedCourse->enrollments()
                ->where('status', 'aprobado')
                ->with('attendanceRecords')
                ->lockForUpdate()
                ->get();
            $minAttendance = $lockedCourse->min_attendance_percentage ?: 75;
            $totalSessions = max(1, (int) ($lockedCourse->total_sessions ?: 4));

            foreach ($approvedEnrollments as $enrollment) {
                $attendedCount = $enrollment->attendanceRecords
                    ->whereIn('status', ['presente', 'tardanza'])
                    ->count();
                $attendancePercentage = round(($attendedCount / $totalSessions) * 100, 1);
                $grade = $enrollment->final_grade !== null ? (float) $enrollment->final_grade : 0.0;

                if ($attendancePercentage < $minAttendance || $grade < 11.0) {
                    throw ValidationException::withMessages([
                        'certificate' => "La matrícula {$enrollment->full_name} no cumple los requisitos para certificación.",
                    ]);
                }
            }

            foreach ($approvedEnrollments as $enrollment) {
                $enrollment->attended_sessions = $enrollment->attendanceRecords
                    ->whereIn('status', ['presente', 'tardanza'])
                    ->count();
                $enrollment->certificate_code = $enrollment->certificate_code ?: CertificateService::makeCertificateCode($enrollment);
                $enrollment->certificate_hash = CertificateService::sign($enrollment);
                $enrollment->certificate_issued_at = $enrollment->certificate_issued_at ?: Carbon::now();
                $enrollment->save();
            }

            return $approvedEnrollments->count();
        });

        return back()->with('success', "Se emitieron exitosamente {$issuedCount} certificados oficiales con sello HMAC-SHA-256.");
    }

    /**
     * Exportar matriz de asistencias a formato CSV para Excel (SIGC-10).
     */
    public function exportAttendanceCsv(Course $course): Response
    {
        $this->authorizeStaff($course);

        $enrollments = $course->enrollments()
            ->with('attendanceRecords')
            ->orderBy('paterno')
            ->orderBy('nombres')
            ->get();

        $totalSessions = $course->total_sessions ?: 4;

        // Armar encabezados dinámicos S1..SN
        $headers = ['Nro', 'DNI', 'Apellidos y Nombres', 'Correo Electrónico', 'Teléfono'];
        for ($i = 1; $i <= $totalSessions; $i++) {
            $headers[] = "Sesión {$i}";
        }
        $headers[] = 'Total Asistencias';
        $headers[] = '% Asistencia';
        $headers[] = 'Horas Efectivas (control de permanencia)';
        $headers[] = 'Estado';

        $output = fopen('php://temp', 'r+');
        if (! is_resource($output)) {
            throw new \RuntimeException('No se pudo abrir el flujo temporal para la exportación.');
        }

        // UTF-8 BOM para que Excel en Windows reconozca tildes y caracteres peruanos
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, $headers, ';');

        foreach ($enrollments as $index => $enrollment) {
            $row = [
                $index + 1,
                $enrollment->dni,
                $enrollment->full_name,
                $enrollment->email,
                $enrollment->phone ?: '-',
            ];

            $recordsBySession = $enrollment->attendanceRecords->keyBy('session_number');

            for ($i = 1; $i <= $totalSessions; $i++) {
                $rec = $recordsBySession->get($i);
                $row[] = $rec ? $this->formatAttendanceCell($rec) : 'FALTA';
            }

            $trackedRecords = $enrollment->attendanceRecords->whereNotNull('minutes_present');

            $row[] = $enrollment->attended_sessions;
            $row[] = "{$enrollment->attendance_percentage}%";
            $row[] = $trackedRecords->isEmpty()
                ? '-'
                : number_format($trackedRecords->sum('minutes_present') / 60, 2);
            $row[] = mb_strtoupper($enrollment->status);

            fputcsv($output, $row, ';');
        }

        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        if ($csv === false) {
            $csv = '';
        }

        $fileName = 'Asistencia_'.preg_replace('/[^A-Za-z0-9_-]/', '_', $course->code).'.csv';

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

    /**
     * Exportar acta oficial de calificaciones a formato CSV para Excel (SIGC-10).
     */
    public function exportActaCsv(Course $course): Response
    {
        $this->authorizeStaff($course);

        $enrollments = $course->enrollments()
            ->orderBy('paterno')
            ->orderBy('nombres')
            ->get();

        $headers = [
            'Nro',
            'DNI',
            'Apellidos y Nombres',
            'Correo',
            'Sesiones Asistidas',
            '% Asistencia',
            'Nota Vigesimal (0-20)',
            'Condición Final',
            'Código Certificado',
            'Firma Hash SHA-256',
        ];

        $output = fopen('php://temp', 'r+');
        if (! is_resource($output)) {
            throw new \RuntimeException('No se pudo abrir el flujo temporal para el acta oficial.');
        }

        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, $headers, ';');

        foreach ($enrollments as $index => $enrollment) {
            $row = [
                $index + 1,
                $enrollment->dni,
                $enrollment->full_name,
                $enrollment->email,
                $enrollment->attended_sessions,
                "{$enrollment->attendance_percentage}%",
                $enrollment->final_grade !== null ? number_format((float) $enrollment->final_grade, 1) : '-',
                mb_strtoupper($enrollment->status),
                $enrollment->certificate_code ?: '-',
                $enrollment->certificate_hash ?: '-',
            ];

            fputcsv($output, $row, ';');
        }

        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        if ($csv === false) {
            $csv = '';
        }

        $fileName = 'Acta_Oficial_'.preg_replace('/[^A-Za-z0-9_-]/', '_', $course->code).'.csv';

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

    /**
     * Vista e impresión oficial del Acta de Evaluación y Asistencia (A4 Institucional).
     */
    public function reportActa(Course $course): InertiaResponse
    {
        $this->authorizeStaff($course);

        $course->load('instructor:id,name,paterno,materno,email,role');
        $enrollments = $course->enrollments()
            ->with('attendanceRecords')
            ->where('status', '!=', 'cancelado')
            ->orderBy('paterno')
            ->orderBy('nombres')
            ->get();

        $totalSessions = max(1, $course->total_sessions);
        $totalEnrolled = $enrollments->count();
        $approvedCount = $enrollments->where('status', 'aprobado')->count();
        $failedCount = $enrollments->where('status', 'reprobado')->count();
        $inProgressCount = $enrollments->whereIn('status', ['inscrito', 'en_curso'])->count();
        $avgGrade = $enrollments->whereNotNull('final_grade')->avg('final_grade');
        $avgAttendance = $enrollments->avg('attendance_percentage');

        $participants = $enrollments->map(function (Enrollment $enrollment) {
            $grade = $enrollment->final_grade !== null ? (float) $enrollment->final_grade : null;

            return [
                'id' => $enrollment->id,
                'dni' => $enrollment->dni,
                'full_name' => $enrollment->full_name,
                'attended_sessions' => $enrollment->attended_sessions,
                'attendance_percentage' => $enrollment->attendance_percentage,
                'final_grade' => $grade !== null ? number_format($grade, 1) : '-',
                'final_grade_text' => $grade !== null ? CertificateService::formatGradeText($grade) : '-',
                'status' => $enrollment->status,
                'organizational_unit' => $enrollment->organizational_unit ?: 'MDSJ',
                'position' => $enrollment->position ?: 'Servidor Municipal',
                'certificate_code' => $enrollment->certificate_code ?: '-',
                'certificate_hash' => $enrollment->certificate_hash ?: '-',
            ];
        });

        $dateRangeFormal = CertificateService::formatSpanishDateRange($course->start_date, $course->end_date);
        $actaDate = $course->acta_closed_at ?: Carbon::now();
        $actaDateFormal = CertificateService::formatSpanishDate($actaDate);

        return Inertia::render('courses/reports/ActaOfficial', [
            'course' => [
                'id' => $course->id,
                'code' => $course->code,
                'pdp_code' => $course->pdp_code,
                'pdp_category' => $course->pdp_category,
                'modality' => $course->modality,
                'title' => $course->title,
                'institution' => $course->institution,
                'hours' => $course->hours,
                'total_sessions' => $course->total_sessions,
                'min_attendance_percentage' => $course->min_attendance_percentage,
                'status' => is_string($course->status) ? $course->status : $course->status->value,
                'is_acta_closed' => $course->isActaClosed(),
                'acta_closed_at' => $course->acta_closed_at?->format('d/m/Y H:i'),
                'date_range_formal' => $dateRangeFormal,
                'acta_date_formal' => $actaDateFormal,
                'instructor_name' => $course->instructor_display_name,
            ],
            'stats' => [
                'total_enrolled' => $totalEnrolled,
                'approved_count' => $approvedCount,
                'failed_count' => $failedCount,
                'in_progress_count' => $inProgressCount,
                'approval_rate' => $totalEnrolled > 0 ? round(($approvedCount / $totalEnrolled) * 100, 1) : 0,
                'avg_grade' => $avgGrade !== null ? round((float) $avgGrade, 1) : '-',
                'avg_attendance' => $avgAttendance !== null ? round((float) $avgAttendance, 1) : '-',
            ],
            'participants' => $participants,
        ]);
    }

    /**
     * Registrar asistencia rápida mediante lector de código de credencial o DNI.
     */
    public function recordByCredential(Request $request, Course $course, AttendanceService $attendanceService): JsonResponse
    {
        $this->authorizeStaff($course);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'session_number' => ['required', 'integer', 'min:1', 'max:'.$course->total_sessions],
            'status' => ['nullable', 'string', 'in:presente,tardanza,falta'],
        ], [
            'code.required' => 'El código de credencial o DNI es obligatorio.',
            'session_number.required' => 'Debe especificar el número de sesión.',
            'session_number.min' => 'El número de sesión debe ser al menos 1.',
            'session_number.max' => "El número de sesión no puede ser mayor a {$course->total_sessions}.",
        ]);

        if ($course->isActaClosed()) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede registrar asistencia porque el acta oficial del curso está cerrada.',
            ], 422);
        }

        $cleanCode = trim($validated['code']);
        $enrollment = $course->enrollments()
            ->where(function ($query) use ($cleanCode) {
                $query->where('credential_code', $cleanCode)
                    ->orWhere('dni', $cleanCode);
            })
            ->where('status', '!=', 'cancelado')
            ->first();

        if (! $enrollment) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontró ningún participante inscrito en este curso con el código o DNI ingresado.',
            ], 404);
        }

        $status = $validated['status'] ?? 'presente';
        $record = $attendanceService->record(
            $course,
            $enrollment,
            (int) $validated['session_number'],
            $status,
            'scan',
            Auth::id(),
        );

        if ($record === null) {
            return response()->json([
                'success' => false,
                'already_recorded' => true,
                'message' => "{$enrollment->full_name} ya está registrado en la sesión {$validated['session_number']}.",
            ], 422);
        }

        $enrollment->refresh();

        return response()->json([
            'success' => true,
            'message' => "Asistencia registrada exitosamente para {$enrollment->full_name}.",
            'participant' => [
                'id' => $enrollment->id,
                'full_name' => $enrollment->full_name,
                'dni' => $enrollment->dni,
                'attended_sessions' => $enrollment->attended_sessions,
                'attendance_percentage' => $enrollment->attendance_percentage,
                'status' => $enrollment->status,
            ],
        ]);
    }

    /**
     * Registrar control de permanencia (Entrada y Salida en auditorio con lector de DNI).
     */
    public function recordPermanenceAttendance(Request $request, Course $course, AttendanceService $attendanceService): JsonResponse
    {
        $this->authorizeStaff($course);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'session_number' => ['required', 'integer', 'min:1', 'max:'.$course->total_sessions],
            'action' => ['nullable', 'string', 'in:auto,check_in,check_out'],
        ], [
            'code.required' => 'El código de barras del DNI o credencial es obligatorio.',
            'session_number.required' => 'Debe especificar el número de sesión.',
            'session_number.min' => 'El número de sesión debe ser al menos 1.',
            'session_number.max' => "El número de sesión no puede ser mayor a {$course->total_sessions}.",
        ]);

        if ($course->isActaClosed()) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede registrar asistencia porque el acta oficial del curso está cerrada.',
            ], 422);
        }

        $cleanCode = trim($validated['code']);
        $enrollment = $course->enrollments()
            ->where(function ($query) use ($cleanCode) {
                $query->where('credential_code', $cleanCode)
                    ->orWhere('dni', $cleanCode);
            })
            ->where('status', '!=', 'cancelado')
            ->first();

        if (! $enrollment) {
            return response()->json([
                'success' => false,
                'message' => "No se encontró ningún participante inscrito en este curso con el DNI o código '{$cleanCode}'.",
            ], 404);
        }

        $result = $attendanceService->recordPermanence(
            $course,
            $enrollment,
            (int) $validated['session_number'],
            $validated['action'] ?? 'auto',
            'scan_dni_auditorio',
            Auth::id(),
        );

        $enrollment->refresh();
        /** @var AttendanceRecord $record */
        $record = $result['record'];
        $actionText = $result['action_performed'] === 'check_in' ? 'ENTRADA' : 'SALIDA';

        return response()->json([
            'success' => true,
            'action_performed' => $result['action_performed'],
            'message' => "¡Marcación de {$actionText} registrada para {$enrollment->full_name}!",
            'participant' => [
                'id' => $enrollment->id,
                'full_name' => $enrollment->full_name,
                'dni' => $enrollment->dni,
                'organizational_unit' => $enrollment->organizational_unit ?: 'Sin área asignada',
                'position' => $enrollment->position ?: 'Servidor Municipal',
                'attended_sessions' => $enrollment->attended_sessions,
                'attendance_percentage' => $enrollment->attendance_percentage,
                'status' => $enrollment->status,
                'check_in_at' => $record->check_in_at?->format('H:i:s'),
                'check_out_at' => $record->check_out_at?->format('H:i:s'),
                'minutes_attended' => $record->minutes_attended,
            ],
        ]);
    }

    /**
     * Agregar material de capacitación o enlace de video/grabación.
     */
    public function storeMaterial(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeStaff($course);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'type' => ['required', 'string', 'in:documento,video,diapositiva,enlace'],
            'url' => ['required', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'title.required' => 'El título del material es obligatorio.',
            'type.required' => 'Debe seleccionar el tipo de recurso.',
            'url.required' => 'El enlace o URL del recurso es obligatorio.',
        ]);

        $course->materials()->create($validated);

        return back()->with('success', 'Recurso / material agregado exitosamente.');
    }

    /**
     * Eliminar material didáctico del curso.
     */
    public function destroyMaterial(Course $course, CourseMaterial $material): RedirectResponse
    {
        $this->authorizeStaff($course);

        if ($material->course_id !== $course->id) {
            abort(404);
        }

        $material->delete();

        return back()->with('success', 'Material eliminado correctamente.');
    }

    /**
     * Consulta interoperable para el Sistema de Gestión Documental (SGD) Cero Papel.
     * Retorna el legajo digital de certificaciones del servidor municipal por DNI.
     */
    public function sgdServantRecords(string $dni): JsonResponse
    {
        $cleanDni = trim($dni);
        if (! preg_match('/^\d{8}$/', $cleanDni)) {
            return response()->json([
                'success' => false,
                'message' => 'El DNI debe contener exactamente 8 dígitos.',
            ], 422);
        }

        $enrollments = Enrollment::with(['course.instructor:id,name,paterno,materno'])
            ->where('dni', $cleanDni)
            ->where('status', '!=', 'cancelado')
            ->whereNotNull('certificate_code')
            ->whereNotNull('certificate_hash')
            ->latest('id')
            ->get();

        $totalHours = (int) $enrollments->sum(fn ($e) => (int) ($e->course?->hours ?: 0));

        return response()->json([
            'success' => true,
            'institution' => 'Municipalidad Distrital de San Jerónimo',
            'system' => 'SIGC-MDSJ Interoperabilidad SGD Cero Papel',
            'dni' => $cleanDni,
            'servant_name' => $enrollments->first()?->full_name,
            'student_name' => $enrollments->first()?->full_name,
            'organizational_unit' => $enrollments->first()?->organizational_unit,
            'position' => $enrollments->first()?->position,
            'total_accredited_hours' => $totalHours,
            'certificates_count' => $enrollments->count(),
            'records' => $enrollments->map(fn ($e) => [
                'certificate_code' => $e->certificate_code,
                'certificate_hash' => $e->certificate_hash,
                'course_code' => $e->course?->code,
                'course_title' => $e->course?->title,
                'pdp_code' => $e->course?->pdp_code,
                'hours' => $e->course?->hours,
                'final_grade' => $e->final_grade,
                'issued_at' => $e->certificate_issued_at?->toIso8601String(),
                'verification_url' => route('certificates.index', ['code' => $e->certificate_code]),
            ]),
        ]);
    }

    /**
     * Celda de la matriz CSV: estado, origen de la marca y minutos de permanencia (SC-32).
     */
    private function formatAttendanceCell(AttendanceRecord $record): string
    {
        $origin = match ($record->method) {
            'dni_lector' => 'lector DNI',
            'qr_proyeccion' => 'QR',
            'manual' => 'manual',
            'offline_sync' => 'offline',
            'scan' => 'credencial',
            default => $record->method,
        };

        $cell = mb_strtoupper(str_replace('_', ' ', $record->status))." ({$origin})";

        if ($record->minutes_present !== null) {
            $cell .= " {$record->minutes_present} min";
        }

        if ($record->justification) {
            $cell .= ' [justificada]';
        }

        return $cell;
    }

    /**
     * Verifica que el usuario autenticado sea administrador.
     */
    private function authorizeAdmin(Course $course): void
    {
        $user = Auth::user();

        if (! $user || ! $user->isAdmin()) {
            abort(403, 'Solo un administrador puede reabrir un acta oficial.');
        }

        $this->authorizeStaff($course);
    }

    /**
     * Verifica que el usuario autenticado sea administrador o el docente a cargo.
     */
    protected function authorizeStaff(Course $course): void
    {
        $user = Auth::user();

        if (! $user) {
            abort(403, 'Acceso denegado. Se requiere autenticación.');
        }

        $isStaff = $user->isAdmin() || ($user->isDocente() && $course->instructor_id === $user->id);

        if (! $isStaff) {
            abort(403, 'No tienes privilegios para gestionar la actividad académica de esta capacitación.');
        }
    }
}

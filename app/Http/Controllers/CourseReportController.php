<?php

namespace App\Http\Controllers;

use App\Enums\EnrollmentStatus;
use App\Models\AttendanceRecord;
use App\Models\Course;
use App\Models\Enrollment;
use App\Services\SpanishAcademicFormatter;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class CourseReportController extends Controller
{
    public function __construct(private readonly SpanishAcademicFormatter $formatter) {}

    /**
     * Exportar matriz de asistencias a formato CSV para Excel (SIGC-10).
     */
    public function exportAttendanceCsv(Course $course): Response
    {
        Gate::authorize('manageAcademic', $course);

        $enrollments = $course->enrollments()
            ->with('attendanceRecords')
            ->orderBy('paterno')
            ->orderBy('nombres')
            ->get();
        $enrollments->each(fn (Enrollment $enrollment) => $enrollment->setRelation('course', $course));

        $totalSessions = $course->total_sessions ?: 4;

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

            $trackedMinutes = $enrollment->attendanceRecords
                ->map(fn (AttendanceRecord $rec): ?int => $rec->minutes_present ?? ($rec->minutes_attended > 0 ? $rec->minutes_attended : null))
                ->filter(fn (?int $minutes): bool => $minutes !== null);

            $row[] = $enrollment->attended_sessions;
            $row[] = "{$enrollment->attendance_percentage}%";
            $row[] = $trackedMinutes->isEmpty()
                ? '-'
                : number_format($trackedMinutes->sum() / 60, 2);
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
        Gate::authorize('manageAcademic', $course);

        $enrollments = $course->enrollments()
            ->orderBy('paterno')
            ->orderBy('nombres')
            ->get();
        $enrollments->each(fn (Enrollment $enrollment) => $enrollment->setRelation('course', $course));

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
        Gate::authorize('manageAcademic', $course);

        $course->load('instructor:id,name,paterno,materno,email,role');
        $enrollments = $course->enrollments()
            ->with('attendanceRecords')
            ->where('status', '!=', EnrollmentStatus::Cancelado->value)
            ->orderBy('paterno')
            ->orderBy('nombres')
            ->get();
        $enrollments->each(fn (Enrollment $enrollment) => $enrollment->setRelation('course', $course));

        $totalEnrolled = $enrollments->count();
        $approvedCount = $enrollments->where('status', EnrollmentStatus::Aprobado->value)->count();
        $failedCount = $enrollments->where('status', EnrollmentStatus::Reprobado->value)->count();
        $inProgressCount = $enrollments->whereIn('status', EnrollmentStatus::inProgressValues())->count();
        $avgGrade = $enrollments->whereNotNull('final_grade')->avg('final_grade');
        $avgAttendance = $enrollments->avg('attendance_percentage');

        $participants = $enrollments->map(function (Enrollment $enrollment): array {
            $grade = $enrollment->final_grade !== null ? (float) $enrollment->final_grade : null;

            return [
                'id' => $enrollment->id,
                'dni' => $enrollment->dni,
                'full_name' => $enrollment->full_name,
                'attended_sessions' => $enrollment->attended_sessions,
                'attendance_percentage' => $enrollment->attendance_percentage,
                'final_grade' => $grade !== null ? number_format($grade, 1) : '-',
                'final_grade_text' => $grade !== null ? $this->formatter->formatGradeText($grade) : '-',
                'status' => $enrollment->status,
                'organizational_unit' => $enrollment->organizational_unit ?: 'MDSJ',
                'position' => $enrollment->position ?: 'Servidor Municipal',
                'certificate_code' => $enrollment->certificate_code ?: '-',
                'certificate_hash' => $enrollment->certificate_hash ?: '-',
            ];
        });

        $dateRangeFormal = $this->formatter->formatDateRange($course->start_date, $course->end_date);
        $actaDate = $course->acta_closed_at ?: Carbon::now();
        $actaDateFormal = $this->formatter->formatDate($actaDate);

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

        $minutes = $record->minutes_present ?? ($record->minutes_attended > 0 ? $record->minutes_attended : null);
        if ($minutes !== null) {
            $cell .= " {$minutes} min";
        }

        if ($record->justification) {
            $cell .= ' [justificada]';
        }

        return $cell;
    }
}

<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Http\Requests\Attendance\RecordSessionAttendanceRequest;
use App\Http\Requests\Attendance\StoreCredentialAttendanceRequest;
use App\Http\Requests\Attendance\StorePermanenceAttendanceRequest;
use App\Http\Requests\Attendance\SyncOfflineAttendanceRequest;
use App\Models\AttendanceRecord;
use App\Models\Course;
use App\Models\Enrollment;
use App\Services\AttendanceQrService;
use App\Services\AttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CourseAcademicController extends Controller
{
    /**
     * Registrar asistencia de una sesión individual (escaneo QR o ingreso manual).
     */
    public function recordSessionAttendance(RecordSessionAttendanceRequest $request, Course $course, int $session, AttendanceService $attendanceService): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();

        $totalSessions = max(1, (int) ($course->total_sessions ?: 4));
        if ($session < 1 || $session > $totalSessions) {
            throw ValidationException::withMessages([
                'session' => "El número de sesión debe estar entre 1 y {$totalSessions}.",
            ]);
        }

        $identifier = trim((string) $validated['identifier']);
        $enrollment = $this->findActiveEnrollment($course, $identifier);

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
            $validated['status'] ?? AttendanceStatus::Presente->value,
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
        Gate::authorize('manageAcademic', $course);

        $totalSessions = max(1, (int) ($course->total_sessions ?: 4));
        if ($session < 1 || $session > $totalSessions) {
            throw ValidationException::withMessages([
                'session' => "El número de sesión debe estar entre 1 y {$totalSessions}.",
            ]);
        }

        return response()->json($attendanceQrService->forSession($course, $session));
    }

    /**
     * Sincronizar lote de asistencias tomadas offline desde el panel del curso.
     */
    public function syncOfflineAttendance(SyncOfflineAttendanceRequest $request, Course $course, AttendanceService $attendanceService): JsonResponse
    {
        $attendanceService->assertCourseOpen($course);
        $validated = $request->validated();

        $syncedCount = 0;
        $skippedCount = 0;

        foreach ($validated['items'] as $item) {
            $identifier = trim((string) $item['identifier']);
            $session = (int) $item['session_number'];

            $enrollment = $this->findActiveEnrollment($course, $identifier);

            if (! $enrollment) {
                $skippedCount++;

                continue;
            }

            $record = $attendanceService->record(
                $course,
                $enrollment,
                $session,
                $item['status'] ?? AttendanceStatus::Presente->value,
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
     * Registrar asistencia rápida mediante lector de código de credencial o DNI.
     */
    public function recordByCredential(StoreCredentialAttendanceRequest $request, Course $course, AttendanceService $attendanceService): JsonResponse
    {
        $validated = $request->validated();

        if ($course->isActaClosed()) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede registrar asistencia porque el acta oficial del curso está cerrada.',
            ], 422);
        }

        $cleanCode = trim((string) $validated['code']);
        $enrollment = $this->findActiveEnrollment($course, $cleanCode);

        if (! $enrollment) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontró ningún participante inscrito en este curso con el código o DNI ingresado.',
            ], 404);
        }

        $status = $validated['status'] ?? AttendanceStatus::Presente->value;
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
    public function recordPermanenceAttendance(StorePermanenceAttendanceRequest $request, Course $course, AttendanceService $attendanceService): JsonResponse
    {
        $validated = $request->validated();

        if ($course->isActaClosed()) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede registrar asistencia porque el acta oficial del curso está cerrada.',
            ], 422);
        }

        $cleanCode = trim((string) $validated['code']);
        $enrollment = $this->findActiveEnrollment($course, $cleanCode);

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
        $effectiveMinutes = $record->minutes_present ?? $record->minutes_attended;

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
                'minutes_present' => $effectiveMinutes,
                'minutes_attended' => $effectiveMinutes,
            ],
        ]);
    }

    private function findActiveEnrollment(Course $course, string $identifier): ?Enrollment
    {
        return Enrollment::query()
            ->where('course_id', $course->id)
            ->where('status', '!=', EnrollmentStatus::Cancelado->value)
            ->where(function ($query) use ($identifier): void {
                $query->where('credential_code', $identifier)
                    ->orWhere('dni', $identifier);
            })
            ->first();
    }
}

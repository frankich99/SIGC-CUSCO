<?php

namespace App\Http\Controllers;

use App\Http\Requests\Attendance\JustifySessionAbsenceRequest;
use App\Http\Requests\Attendance\StoreKioskMarkRequest;
use App\Http\Requests\Attendance\SyncKioskMarksRequest;
use App\Models\AttendanceMark;
use App\Models\Course;
use App\Models\Enrollment;
use App\Services\AttendancePermanenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Kiosco de ingreso/salida con lector de DNI y padrón en vivo por sesión (SC-32, SC-33).
 */
class AttendanceKioskController extends Controller
{
    public function __construct(private readonly AttendancePermanenceService $permanence) {}

    /**
     * Pantalla de kiosco para la puerta del auditorio.
     */
    public function show(Request $request, Course $course, int $session): Response
    {
        Gate::authorize('manageAttendance', $course);

        $mode = $request->query('modo') === AttendanceMark::TYPE_EXIT
            ? AttendanceMark::TYPE_EXIT
            : AttendanceMark::TYPE_ENTRY;

        return Inertia::render('attendance/Kiosk', [
            'course' => [
                'id' => $course->id,
                'code' => $course->code,
                'title' => $course->title,
                'total_sessions' => max(1, (int) ($course->total_sessions ?: 4)),
                'is_acta_closed' => $course->isActaClosed(),
            ],
            'roster' => $this->permanence->roster($course, $session),
            'initialMode' => $mode,
        ]);
    }

    /**
     * Registrar una marca de ingreso o salida (lector de DNI o modo alterno).
     */
    public function storeMark(StoreKioskMarkRequest $request, Course $course, int $session): JsonResponse
    {
        $validated = $request->validated();

        $result = $this->permanence->registerMark(
            $course,
            $session,
            (string) $validated['identifier'],
            (string) $validated['type'],
            (string) ($validated['origin'] ?? AttendanceMark::ORIGIN_DNI_READER),
            $request->user()?->id,
        );

        $status = match ($result['result']) {
            AttendancePermanenceService::RESULT_ENTRY => 201,
            AttendancePermanenceService::RESULT_ATTENDED, AttendancePermanenceService::RESULT_PARTIAL => 200,
            AttendancePermanenceService::RESULT_DUPLICATE => 409,
            default => 422,
        };

        return response()->json($result, $status);
    }

    /**
     * Sincronizar las marcaciones que el kiosco guardó sin conexión (SC-52, HU-11.3).
     *
     * Responde una línea por `client_uuid`; reenviar el mismo lote es seguro.
     */
    public function syncMarks(SyncKioskMarksRequest $request, Course $course, int $session): JsonResponse
    {
        $validated = $request->validated();

        /** @var list<array{client_uuid: string, identifier: string, type: string, origin?: string|null, captured_at: string}> $marks */
        $marks = $validated['marks'];

        return response()->json([
            'results' => $this->permanence->syncMarks($course, $session, $marks, $request->user()?->id),
        ]);
    }

    /**
     * Padrón en vivo de la sesión (presentes, ausentes, hora de marcación, origen y «No inscritos»).
     */
    public function roster(Course $course, int $session): JsonResponse
    {
        Gate::authorize('manageAttendance', $course);

        return response()->json($this->permanence->roster($course, $session));
    }

    /**
     * Cerrar la sesión: quien solo tiene marca de ingreso queda «Sin salida».
     */
    public function close(Request $request, Course $course, int $session): JsonResponse
    {
        Gate::authorize('manageAttendance', $course);

        $count = $this->permanence->closeSession($course, $session, $request->user()?->id);

        return response()->json([
            'success' => true,
            'without_exit' => $count,
            'message' => $count > 0
                ? "Sesión {$session} cerrada. {$count} participante(s) quedaron «Sin salida»."
                : "Sesión {$session} cerrada. Todos los ingresos tienen marca de salida.",
        ]);
    }

    /**
     * Justificar una sesión «Sin salida» con motivo (queda en bitácora con usuario y hora).
     */
    public function justify(JustifySessionAbsenceRequest $request, Course $course, int $session, Enrollment $enrollment): JsonResponse
    {
        $validated = $request->validated();

        $userId = $request->user()?->id;
        abort_if($userId === null, 403);

        $record = $this->permanence->justify($course, $enrollment, $session, trim((string) $validated['reason']), $userId);

        return response()->json([
            'success' => true,
            'message' => "Sesión {$session} justificada para {$enrollment->full_name}.",
            'justified_at' => $record->justified_at?->toIso8601String(),
        ]);
    }
}

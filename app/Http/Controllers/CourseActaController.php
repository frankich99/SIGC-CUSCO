<?php

namespace App\Http\Controllers;

use App\Enums\CourseStatus;
use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Services\AcademicEvaluationService;
use App\Services\CertificateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CourseActaController extends Controller
{
    public function __construct(private readonly AcademicEvaluationService $evaluationService) {}

    /**
     * Cierre oficial e irreversible del acta de notas y calificaciones (SIGC-5).
     */
    public function close(Course $course): RedirectResponse
    {
        Gate::authorize('manageAcademic', $course);

        $closed = DB::transaction(function () use ($course): bool {
            $lockedCourse = Course::query()
                ->whereKey($course->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedCourse->isActaClosed()) {
                return false;
            }

            $enrollments = $lockedCourse->enrollments()
                ->with('attendanceRecords')
                ->where('status', '!=', EnrollmentStatus::Cancelado->value)
                ->lockForUpdate()
                ->get();

            foreach ($enrollments as $enrollment) {
                $evaluation = $this->evaluationService->evaluate($lockedCourse, $enrollment);

                $enrollment->update([
                    'attended_sessions' => $evaluation['attended_sessions'],
                    'status' => $evaluation['status']->value,
                ]);
            }

            $lockedCourse->update([
                'acta_closed_at' => now(),
                'acta_closed_by' => Auth::id(),
                'status' => CourseStatus::Concluido->value,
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
    public function reopen(Course $course): RedirectResponse
    {
        Gate::authorize('reopenActa', $course);

        $reopened = DB::transaction(function () use ($course): bool {
            $lockedCourse = Course::query()
                ->whereKey($course->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedCourse->isActaClosed()) {
                return false;
            }

            // Al reabrir el acta para alterar notas o asistencias, los certificados emitidos quedan revocados
            // hasta volver a cerrar el acta y emitirlos nuevamente con su firma actualizada.
            $lockedCourse->enrollments()->update([
                'certificate_code' => null,
                'certificate_hash' => null,
                'certificate_issued_at' => null,
            ]);

            $lockedCourse->update([
                'acta_closed_at' => null,
                'acta_closed_by' => null,
                'status' => CourseStatus::EnCurso->value,
            ]);

            return true;
        });

        if (! $reopened) {
            return back()->with('error', 'El acta oficial del curso ya se encuentra abierta para edición.');
        }

        return back()->with('success', '¡Acta oficial reactivada exitosamente! Los certificados previos fueron invalidados hasta emitir el nuevo cierre.');
    }

    /**
     * Emisión en lote de certificados digitales oficiales para aprobados (SIGC-6).
     */
    public function bulkIssue(Course $course): RedirectResponse
    {
        Gate::authorize('manageAcademic', $course);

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
                ->where('status', EnrollmentStatus::Aprobado->value)
                ->with('attendanceRecords')
                ->lockForUpdate()
                ->get();

            foreach ($approvedEnrollments as $enrollment) {
                $evaluation = $this->evaluationService->evaluate($lockedCourse, $enrollment);

                if (! $evaluation['approved']) {
                    throw ValidationException::withMessages([
                        'certificate' => "La matrícula {$enrollment->full_name} no cumple los requisitos para certificación.",
                    ]);
                }
            }

            foreach ($approvedEnrollments as $enrollment) {
                $evaluation = $this->evaluationService->evaluate($lockedCourse, $enrollment);
                $enrollment->attended_sessions = $evaluation['attended_sessions'];
                $enrollment->certificate_code = $enrollment->certificate_code ?: CertificateService::makeCertificateCode($enrollment);
                $enrollment->certificate_hash = CertificateService::sign($enrollment);
                $enrollment->certificate_issued_at = $enrollment->certificate_issued_at ?: Carbon::now();
                $enrollment->save();
            }

            return $approvedEnrollments->count();
        });

        return back()->with('success', "Se emitieron exitosamente {$issuedCount} certificados oficiales con sello HMAC-SHA-256.");
    }
}

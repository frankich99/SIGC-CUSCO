<?php

namespace App\Http\Controllers;

use App\Enums\CourseStatus;
use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Panel institucional principal con métricas PDP, cursos dictados y matrículas propias.
     */
    public function __invoke(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $taughtCourses = [];

        if ($user->isAdmin() || $user->isDocente()) {
            $query = Course::with('instructor:id,name,paterno,materno')
                ->withCount(['enrollments' => fn ($q) => $q->where('status', '!=', EnrollmentStatus::Cancelado->value)]);

            if ($user->isDocente()) {
                $query->where('instructor_id', $user->id);
            }

            $taughtCourses = $query->latest('id')->take(6)->get();
        }

        $studentEnrollments = Enrollment::with(['course.instructor:id,name,paterno,materno'])
            ->where(function ($query) use ($user): void {
                $query->where('user_id', $user->id);

                if ($user->dni) {
                    $query->orWhere('dni', $user->dni);
                }
            })
            ->where('status', '!=', EnrollmentStatus::Cancelado->value)
            ->latest('id')
            ->get();

        $openCourses = Course::with('instructor:id,name,paterno,materno')
            ->withCount(['enrollments' => fn ($q) => $q->where('status', '!=', EnrollmentStatus::Cancelado->value)])
            ->where('status', CourseStatus::Abierto->value)
            ->latest('id')
            ->take(6)
            ->get();

        $pdpTotal = Course::whereNotNull('pdp_code')->count();
        $pdpCompleted = Course::whereNotNull('pdp_code')
            ->where('status', CourseStatus::Concluido->value)
            ->count();
        $pdpRate = $pdpTotal > 0 ? round(($pdpCompleted / $pdpTotal) * 100, 1) : 0.0;

        $pdpMetrics = [
            'pdpTotal' => $pdpTotal,
            'pdpCompleted' => $pdpCompleted,
            'pdpExecutionRate' => $pdpRate,
            'budgetAllocated' => (float) Course::sum('budget_allocated'),
            'budgetExecuted' => (float) Course::sum('budget_executed'),
            'totalTrainingHours' => (int) Course::sum('hours'),
            'unitBreakdown' => Enrollment::whereNotNull('organizational_unit')
                ->where('status', '!=', EnrollmentStatus::Cancelado->value)
                ->toBase()
                ->selectRaw('organizational_unit, count(*) as total')
                ->groupBy('organizational_unit')
                ->orderByDesc('total')
                ->take(6)
                ->get(),
            'modalityBreakdown' => Course::query()
                ->toBase()
                ->selectRaw('modality, count(*) as total')
                ->groupBy('modality')
                ->get(),
        ];

        return Inertia::render('Dashboard', [
            'metrics' => [
                'totalCourses' => Course::count(),
                'openCourses' => Course::where('status', CourseStatus::Abierto->value)->count(),
                'taughtCount' => $user->isDocente() ? Course::where('instructor_id', $user->id)->count() : Course::count(),
                'enrolledCount' => count($studentEnrollments),
            ],
            'pdpMetrics' => $pdpMetrics,
            'taughtCourses' => $taughtCourses,
            'studentEnrollments' => $studentEnrollments,
            'openCourses' => $openCourses,
        ]);
    }
}

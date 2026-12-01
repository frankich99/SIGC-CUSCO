<?php

namespace App\Http\Controllers;

use App\Enums\CourseStatus;
use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\Enrollment;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * Portada pública con catálogo priorizado de capacitaciones y métricas generales.
     */
    public function __invoke(): Response
    {
        $courses = Course::with('instructor:id,name,paterno,materno')
            ->withCount(['enrollments' => function ($query): void {
                $query->where('status', '!=', EnrollmentStatus::Cancelado->value);
            }])
            ->orderByRaw("CASE status
                WHEN 'abierto' THEN 1
                WHEN 'en_curso' THEN 2
                WHEN 'concluido' THEN 3
                ELSE 4 END")
            ->latest('id')
            ->get();

        $stats = [
            'totalCourses' => Course::count(),
            'openCourses' => Course::where('status', CourseStatus::Abierto->value)->count(),
            'totalEnrolled' => Enrollment::where('status', '!=', EnrollmentStatus::Cancelado->value)->count(),
        ];

        return Inertia::render('Welcome', [
            'courses' => $courses,
            'stats' => $stats,
        ]);
    }
}

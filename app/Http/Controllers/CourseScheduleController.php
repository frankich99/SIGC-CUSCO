<?php

namespace App\Http\Controllers;

use App\Enums\CourseStatus;
use App\Enums\EnrollmentStatus;
use App\Http\Requests\FilterSchedulesRequest;
use App\Models\Course;
use App\Services\CourseScheduleService;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class CourseScheduleController extends Controller
{
    /**
     * Muestra la vista pública de consulta de horarios y cronogramas de capacitación.
     */
    public function index(FilterSchedulesRequest $request, CourseScheduleService $scheduleService): Response
    {
        ['schedules' => $schedules, 'filters' => $filters] = $this->resolveFilteredSchedules($request, $scheduleService);

        $statuses = array_map(fn (CourseStatus $status): array => [
            'value' => $status->value,
            'label' => $status->label(),
        ], CourseStatus::cases());

        $modalities = [
            ['value' => 'presencial', 'label' => 'Presencial'],
            ['value' => 'virtual', 'label' => 'Virtual'],
            ['value' => 'hibrido', 'label' => 'Híbrido'],
        ];

        return Inertia::render('schedules/Index', [
            'schedules' => $schedules,
            'filters' => $filters,
            'statuses' => $statuses,
            'modalities' => $modalities,
        ]);
    }

    /**
     * Endpoint JSON para consulta y filtrado de horarios de capacitaciones.
     */
    public function api(FilterSchedulesRequest $request, CourseScheduleService $scheduleService): JsonResponse
    {
        ['schedules' => $schedules, 'filters' => $filters] = $this->resolveFilteredSchedules($request, $scheduleService);

        return response()->json([
            'success' => true,
            'total' => count($schedules),
            'filters' => $filters,
            'schedules' => $schedules,
        ]);
    }

    /**
     * Valida los filtros de consulta y obtiene los horarios ordenados desde el servicio de dominio.
     *
     * @return array{
     *     schedules: list<array<string, mixed>>,
     *     filters: array{search: string, modality: string, status: string, date: string}
     * }
     */
    private function resolveFilteredSchedules(FilterSchedulesRequest $request, CourseScheduleService $scheduleService): array
    {
        $validated = $request->validated();

        $filters = [
            'search' => (string) ($validated['search'] ?? ''),
            'modality' => (string) ($validated['modality'] ?? 'all'),
            'status' => (string) ($validated['status'] ?? 'all'),
            'date' => (string) ($validated['date'] ?? ''),
        ];

        $courses = Course::query()
            ->with(['instructor:id,name,paterno,materno'])
            ->withCount(['enrollments' => fn ($query) => $query->where('status', '!=', EnrollmentStatus::Cancelado->value)])
            ->when($filters['modality'] !== 'all', function ($query) use ($filters): void {
                $query->where('modality', $filters['modality']);
            })
            ->when($filters['status'] !== 'all', function ($query) use ($filters): void {
                $query->where('status', $filters['status']);
            })
            ->when($filters['date'] !== '', function ($query) use ($filters): void {
                $query->whereDate('start_date', '<=', $filters['date'])
                    ->whereDate('end_date', '>=', $filters['date']);
            })
            ->get();

        return [
            'schedules' => $scheduleService->querySchedules($courses, $filters),
            'filters' => $filters,
        ];
    }
}

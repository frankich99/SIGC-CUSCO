<?php

namespace App\Services;

use App\Enums\CourseStatus;
use App\Models\Course;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

/**
 * Servicio de dominio para cálculo, validación y consulta de horarios de capacitaciones.
 */
class CourseScheduleService
{
    /**
     * Bloques horarios base por modalidad institucional (hora de inicio en formato HH:MM).
     *
     * @var array<string, array{start_time: string, default_location: string}>
     */
    private const MODALITY_DEFAULTS = [
        'presencial' => [
            'start_time' => '08:30',
            'default_location' => 'Auditorio Municipal MDSJ',
        ],
        'virtual' => [
            'start_time' => '18:30',
            'default_location' => 'Sala Virtual Institucional',
        ],
        'hibrido' => [
            'start_time' => '15:00',
            'default_location' => 'Auditorio MDSJ / Sala Virtual',
        ],
    ];

    /**
     * Construye el horario y cronograma de sesiones de una capacitación.
     *
     * @return array{
     *     course_id: int|null,
     *     code: string,
     *     title: string,
     *     modality: string,
     *     status: string,
     *     instructor: string,
     *     start_date: string,
     *     end_date: string,
     *     hours: int,
     *     total_sessions: int,
     *     session_minutes: int,
     *     time_range: string,
     *     location: string,
     *     enrollments_count: int,
     *     capacity: int,
     *     sessions: list<array{
     *         session_number: int,
     *         date: string,
     *         date_formatted: string,
     *         start_time: string,
     *         end_time: string,
     *         time_range: string,
     *         location: string,
     *         modality: string
     *     }>
     * }
     */
    public function buildCourseSchedule(Course $course): array
    {
        if (empty($course->start_date) || empty($course->end_date)) {
            throw new InvalidArgumentException('Las fechas de inicio y fin son obligatorias para generar el horario.');
        }

        $start = Carbon::parse($course->start_date)->startOfDay();
        $end = Carbon::parse($course->end_date)->startOfDay();

        if ($end->lt($start)) {
            throw new InvalidArgumentException('La fecha de fin no puede ser anterior a la fecha de inicio.');
        }

        $hours = (int) $course->hours;
        $rawSessions = $course->getAttribute('total_sessions');
        $totalSessions = $rawSessions === null ? 4 : (int) $rawSessions;

        if ($hours <= 0 || $totalSessions <= 0) {
            throw new InvalidArgumentException('Las horas académicas y el número de sesiones deben ser mayores a cero.');
        }

        $modality = $this->normalizeModality($course->modality);
        $sessionMinutes = max(1, (int) round(($hours * 60) / $totalSessions));
        $slot = $this->resolveTimeSlot($modality, $sessionMinutes, $course->virtual_meeting_url);
        $sessions = $this->distributeSessions($start, $end, $totalSessions, $slot, $modality);

        return [
            'course_id' => $course->id ? (int) $course->id : null,
            'code' => (string) $course->code,
            'title' => (string) $course->title,
            'modality' => $modality,
            'status' => $this->resolveStatusValue($course->status),
            'instructor' => $this->resolveInstructorName($course),
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'hours' => $hours,
            'total_sessions' => $totalSessions,
            'session_minutes' => $sessionMinutes,
            'time_range' => "{$slot['start_time']} - {$slot['end_time']}",
            'location' => $slot['location'],
            'enrollments_count' => (int) ($course->enrollments_count ?? 0),
            'capacity' => (int) ($course->capacity ?? 0),
            'sessions' => $sessions,
        ];
    }

    /**
     * Consulta y filtra horarios de una colección de cursos.
     *
     * @param  iterable<int, Course>  $courses
     * @param  array{search?: ?string, modality?: ?string, status?: ?string, date?: ?string}  $filters
     * @return list<array<string, mixed>>
     */
    public function querySchedules(iterable $courses, array $filters = []): array
    {
        $search = mb_strtolower(trim((string) ($filters['search'] ?? '')));
        $modality = trim((string) ($filters['modality'] ?? 'all'));
        $status = trim((string) ($filters['status'] ?? 'all'));
        $targetDate = $this->parseOptionalDateFilter($filters['date'] ?? null);

        $schedules = [];

        foreach ($courses as $course) {
            $schedule = $this->buildCourseSchedule($course);

            if (! $this->matchesFilters($schedule, $search, $modality, $status, $targetDate)) {
                continue;
            }

            $schedules[] = $schedule;
        }

        usort($schedules, fn (array $a, array $b): int => [$a['start_date'], $a['code']] <=> [$b['start_date'], $b['code']]);

        return $schedules;
    }

    /**
     * Determina si dos cursos activos asignados al mismo docente presentan cruce de horario.
     */
    public function hasInstructorConflict(Course $first, Course $second): bool
    {
        if ($first->instructor_id === null || $second->instructor_id === null) {
            return false;
        }

        if ((int) $first->instructor_id !== (int) $second->instructor_id) {
            return false;
        }

        $inactiveStatuses = [CourseStatus::Concluido->value, CourseStatus::Cancelado->value];
        if (
            in_array($this->resolveStatusValue($first->status), $inactiveStatuses, true)
            || in_array($this->resolveStatusValue($second->status), $inactiveStatuses, true)
        ) {
            return false;
        }

        $firstSchedule = $this->buildCourseSchedule($first);
        $secondSchedule = $this->buildCourseSchedule($second);

        $datesOverlap = $firstSchedule['start_date'] <= $secondSchedule['end_date']
            && $secondSchedule['start_date'] <= $firstSchedule['end_date'];

        if (! $datesOverlap) {
            return false;
        }

        [$firstStart, $firstEnd] = explode(' - ', $firstSchedule['time_range']);
        [$secondStart, $secondEnd] = explode(' - ', $secondSchedule['time_range']);

        return $firstStart < $secondEnd && $secondStart < $firstEnd;
    }

    /**
     * Busca un curso activo existente del mismo docente cuyo horario se superponga.
     */
    public function findInstructorConflict(Course $candidate, ?int $ignoreCourseId = null): ?Course
    {
        if ($candidate->instructor_id === null) {
            return null;
        }

        $activeCourses = Course::query()
            ->where('instructor_id', $candidate->instructor_id)
            ->when($ignoreCourseId !== null, function ($query) use ($ignoreCourseId): void {
                $query->whereKeyNot($ignoreCourseId);
            })
            ->whereNotIn('status', [CourseStatus::Concluido->value, CourseStatus::Cancelado->value])
            ->get();

        foreach ($activeCourses as $existing) {
            if ($this->hasInstructorConflict($candidate, $existing)) {
                return $existing;
            }
        }

        return null;
    }

    /**
     * Calcula el bloque horario y ubicación según la modalidad del curso.
     *
     * @return array{start_time: string, end_time: string, location: string}
     */
    private function resolveTimeSlot(string $modality, int $sessionMinutes, ?string $virtualUrl): array
    {
        $config = self::MODALITY_DEFAULTS[$modality] ?? self::MODALITY_DEFAULTS['presencial'];
        $blockMinutes = min(Course::MAX_SESSION_BLOCK_MINUTES, max(45, $sessionMinutes));

        $startTime = Carbon::createFromFormat('H:i', $config['start_time']);
        $endTime = $startTime->copy()->addMinutes($blockMinutes);

        $location = $config['default_location'];
        if ($modality === 'virtual' && ! empty($virtualUrl)) {
            $location = $virtualUrl;
        }

        return [
            'start_time' => $startTime->format('H:i'),
            'end_time' => $endTime->format('H:i'),
            'location' => $location,
        ];
    }

    /**
     * Distribuye uniformemente las sesiones entre la fecha de inicio y fin.
     *
     * @param  array{start_time: string, end_time: string, location: string}  $slot
     * @return list<array{
     *     session_number: int,
     *     date: string,
     *     date_formatted: string,
     *     start_time: string,
     *     end_time: string,
     *     time_range: string,
     *     location: string,
     *     modality: string
     * }>
     */
    private function distributeSessions(
        Carbon $start,
        Carbon $end,
        int $totalSessions,
        array $slot,
        string $modality,
    ): array {
        $spanDays = (int) $start->diffInDays($end);
        $sessions = [];

        for ($index = 0; $index < $totalSessions; $index++) {
            $offsetDays = $totalSessions === 1
                ? 0
                : (int) round(($index * $spanDays) / ($totalSessions - 1));

            $sessionDate = $start->copy()->addDays($offsetDays);

            $sessions[] = [
                'session_number' => $index + 1,
                'date' => $sessionDate->toDateString(),
                'date_formatted' => $sessionDate->format('d/m/Y'),
                'start_time' => $slot['start_time'],
                'end_time' => $slot['end_time'],
                'time_range' => "{$slot['start_time']} - {$slot['end_time']}",
                'location' => $slot['location'],
                'modality' => $modality,
            ];
        }

        return $sessions;
    }

    /**
     * Verifica si un horario calculado cumple con los criterios de búsqueda.
     *
     * @param  array<string, mixed>  $schedule
     */
    private function matchesFilters(
        array $schedule,
        string $search,
        string $modality,
        string $status,
        ?string $targetDate,
    ): bool {
        if ($modality !== '' && $modality !== 'all' && $schedule['modality'] !== $modality) {
            return false;
        }

        if ($status !== '' && $status !== 'all' && $schedule['status'] !== $status) {
            return false;
        }

        if ($targetDate !== null && ($targetDate < $schedule['start_date'] || $targetDate > $schedule['end_date'])) {
            return false;
        }

        if ($search !== '') {
            $haystack = mb_strtolower("{$schedule['code']} {$schedule['title']} {$schedule['instructor']} {$schedule['location']}");
            if (! str_contains($haystack, $search)) {
                return false;
            }
        }

        return true;
    }

    private function parseOptionalDateFilter(?string $date): ?string
    {
        $trimmed = trim((string) ($date ?? ''));
        if ($trimmed === '') {
            return null;
        }

        $parsed = Carbon::createFromFormat('Y-m-d', $trimmed);
        if (! $parsed || $parsed->format('Y-m-d') !== $trimmed) {
            throw new InvalidArgumentException('La fecha de consulta debe tener el formato YYYY-MM-DD.');
        }

        return $trimmed;
    }

    private function normalizeModality(?string $modality): string
    {
        $value = mb_strtolower(trim((string) ($modality ?? 'presencial')));

        return array_key_exists($value, self::MODALITY_DEFAULTS) ? $value : 'presencial';
    }

    private function resolveStatusValue(CourseStatus|string|null $status): string
    {
        if ($status instanceof CourseStatus) {
            return $status->value;
        }

        return $status ? (string) $status : CourseStatus::Abierto->value;
    }

    private function resolveInstructorName(Course $course): string
    {
        if (! empty($course->instructor_name)) {
            return (string) $course->instructor_name;
        }

        if ($course->relationLoaded('instructor') && $course->instructor !== null) {
            $parts = array_filter([
                $course->instructor->name,
                $course->instructor->paterno,
                $course->instructor->materno,
            ]);

            return implode(' ', $parts) ?: $course->instructor->name;
        }

        return 'Ponente / Docente por asignar';
    }
}

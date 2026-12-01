<?php

use App\Enums\CourseStatus;
use App\Models\Course;
use App\Services\CourseScheduleService;

it('builds an ordered session schedule with modality time slot and evenly distributed dates', function () {
    $course = new Course([
        'code' => 'SIGC-2026-010',
        'title' => 'Taller de Calidad de Software',
        'modality' => 'presencial',
        'status' => CourseStatus::Abierto,
        'instructor_name' => 'Ing. Aldo Yaranga',
        'start_date' => '2026-11-02',
        'end_date' => '2026-11-11',
        'hours' => 12,
        'total_sessions' => 4,
    ]);

    $service = new CourseScheduleService;
    $schedule = $service->buildCourseSchedule($course);

    expect($schedule['code'])->toBe('SIGC-2026-010')
        ->and($schedule['time_range'])->toBe('08:30 - 11:30')
        ->and($schedule['location'])->toBe('Auditorio Municipal MDSJ')
        ->and($schedule['session_minutes'])->toBe(180)
        ->and($schedule['sessions'])->toHaveCount(4)
        ->and(array_column($schedule['sessions'], 'date'))->toBe([
            '2026-11-02',
            '2026-11-05',
            '2026-11-08',
            '2026-11-11',
        ]);
});

it('assigns virtual meeting location and evening schedule for virtual modality', function () {
    $course = new Course([
        'code' => 'SIGC-2026-011',
        'title' => 'Gestión Digital y Cero Papel',
        'modality' => 'virtual',
        'virtual_meeting_url' => 'https://meet.google.com/mdsj-pdp-2026',
        'status' => CourseStatus::EnCurso,
        'instructor_name' => 'Franki Choquenaira',
        'start_date' => '2026-11-10',
        'end_date' => '2026-11-10',
        'hours' => 2,
        'total_sessions' => 1,
    ]);

    $service = new CourseScheduleService;
    $schedule = $service->buildCourseSchedule($course);

    expect($schedule['time_range'])->toBe('18:30 - 20:30')
        ->and($schedule['location'])->toBe('https://meet.google.com/mdsj-pdp-2026')
        ->and($schedule['sessions'])->toHaveCount(1)
        ->and($schedule['sessions'][0]['date'])->toBe('2026-11-10');
});

it('rejects inverted date range when end date is before start date', function () {
    $course = new Course([
        'code' => 'SIGC-2026-ERR1',
        'title' => 'Curso con Fechas Invertidas',
        'modality' => 'presencial',
        'status' => CourseStatus::Abierto,
        'start_date' => '2026-11-20',
        'end_date' => '2026-11-10',
        'hours' => 10,
        'total_sessions' => 4,
    ]);

    $service = new CourseScheduleService;

    expect(fn () => $service->buildCourseSchedule($course))
        ->toThrow(InvalidArgumentException::class, 'La fecha de fin no puede ser anterior a la fecha de inicio.');
});

it('rejects non positive session count or hours', function (int $hours, int $sessions) {
    $course = new Course([
        'code' => 'SIGC-2026-ERR2',
        'title' => 'Curso Inválido',
        'modality' => 'presencial',
        'status' => CourseStatus::Abierto,
        'start_date' => '2026-11-01',
        'end_date' => '2026-11-10',
        'hours' => $hours,
        'total_sessions' => $sessions,
    ]);

    $service = new CourseScheduleService;

    expect(fn () => $service->buildCourseSchedule($course))
        ->toThrow(InvalidArgumentException::class);
})->with([
    'zero hours' => [0, 4],
    'negative hours' => [-5, 4],
    'zero sessions' => [20, 0],
    'negative sessions' => [20, -2],
]);

it('filters schedules by modality status search term and target date', function () {
    $laravel = new Course([
        'code' => 'SIGC-2026-001',
        'title' => 'Laravel y Pruebas Unitarias',
        'modality' => 'presencial',
        'status' => CourseStatus::Abierto,
        'instructor_name' => 'Aldo Yaranga',
        'start_date' => '2026-11-01',
        'end_date' => '2026-11-15',
        'hours' => 16,
        'total_sessions' => 4,
    ]);
    $ceroPapel = new Course([
        'code' => 'SIGC-2026-003',
        'title' => 'Gestión Pública y Cero Papel',
        'modality' => 'virtual',
        'status' => CourseStatus::EnCurso,
        'instructor_name' => 'Franki Choquenaira',
        'start_date' => '2026-11-10',
        'end_date' => '2026-11-25',
        'hours' => 12,
        'total_sessions' => 4,
    ]);

    $service = new CourseScheduleService;
    $results = $service->querySchedules([$laravel, $ceroPapel], [
        'modality' => 'virtual',
        'status' => 'en_curso',
        'search' => 'cero papel',
        'date' => '2026-11-18',
    ]);

    expect($results)->toHaveCount(1)
        ->and($results[0]['code'])->toBe('SIGC-2026-003');
});

it('detects schedule conflict when same instructor has overlapping active courses', function () {
    $courseA = new Course([
        'code' => 'SIGC-2026-020',
        'title' => 'Curso A',
        'instructor_id' => 7,
        'modality' => 'presencial',
        'status' => CourseStatus::Abierto,
        'start_date' => '2026-11-01',
        'end_date' => '2026-11-15',
        'hours' => 12,
        'total_sessions' => 4,
    ]);
    $courseB = new Course([
        'code' => 'SIGC-2026-021',
        'title' => 'Curso B',
        'instructor_id' => 7,
        'modality' => 'presencial',
        'status' => CourseStatus::EnCurso,
        'start_date' => '2026-11-10',
        'end_date' => '2026-11-20',
        'hours' => 12,
        'total_sessions' => 4,
    ]);

    $service = new CourseScheduleService;

    expect($service->hasInstructorConflict($courseA, $courseB))->toBeTrue();
});

it('ignores conflict checks when courses have different instructors or one is concluded', function () {
    $courseA = new Course([
        'code' => 'SIGC-2026-022',
        'title' => 'Curso A',
        'instructor_id' => 7,
        'modality' => 'presencial',
        'status' => CourseStatus::Abierto,
        'start_date' => '2026-11-01',
        'end_date' => '2026-11-15',
        'hours' => 12,
        'total_sessions' => 4,
    ]);
    $concludedSameInstructor = new Course([
        'code' => 'SIGC-2026-023',
        'title' => 'Curso Concluido',
        'instructor_id' => 7,
        'modality' => 'presencial',
        'status' => CourseStatus::Concluido,
        'start_date' => '2026-11-05',
        'end_date' => '2026-11-12',
        'hours' => 12,
        'total_sessions' => 4,
    ]);
    $differentModalitySlot = new Course([
        'code' => 'SIGC-2026-024',
        'title' => 'Curso Virtual Nocturno',
        'instructor_id' => 7,
        'modality' => 'virtual',
        'status' => CourseStatus::Abierto,
        'start_date' => '2026-11-05',
        'end_date' => '2026-11-12',
        'hours' => 8,
        'total_sessions' => 4,
    ]);

    $service = new CourseScheduleService;

    expect($service->hasInstructorConflict($courseA, $concludedSameInstructor))->toBeFalse()
        ->and($service->hasInstructorConflict($courseA, $differentModalitySlot))->toBeFalse();
});

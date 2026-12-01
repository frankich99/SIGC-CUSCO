<?php

use App\Enums\CourseStatus;
use App\Models\Course;
use Inertia\Testing\AssertableInertia as Assert;

test('guest can view public schedules page at /horarios', function () {
    Course::factory()->create([
        'code' => 'SIGC-2026-101',
        'title' => 'Pruebas Unitarias con TDD',
        'modality' => 'presencial',
        'status' => CourseStatus::Abierto,
        'start_date' => '2026-11-01',
        'end_date' => '2026-11-15',
        'hours' => 16,
        'total_sessions' => 4,
    ]);

    $response = $this->get(route('schedules.index'));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('schedules/Index')
        ->has('schedules', 1)
        ->where('schedules.0.code', 'SIGC-2026-101')
        ->where('schedules.0.time_range', '08:30 - 12:30')
    );
});

test('schedules api returns filtered schedules by modality and status', function () {
    Course::factory()->create([
        'code' => 'SIGC-2026-102',
        'title' => 'Taller Presencial',
        'modality' => 'presencial',
        'status' => CourseStatus::Abierto,
        'start_date' => '2026-11-01',
        'end_date' => '2026-11-10',
        'hours' => 12,
        'total_sessions' => 4,
    ]);
    Course::factory()->create([
        'code' => 'SIGC-2026-103',
        'title' => 'Seminario Virtual SGD',
        'modality' => 'virtual',
        'status' => CourseStatus::EnCurso,
        'start_date' => '2026-11-05',
        'end_date' => '2026-11-20',
        'hours' => 8,
        'total_sessions' => 4,
    ]);

    $response = $this->getJson(route('api.schedules', [
        'modality' => 'virtual',
        'status' => 'en_curso',
    ]));

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('total', 1)
        ->assertJsonPath('schedules.0.code', 'SIGC-2026-103');
});

test('schedules api filters courses active on a specific date', function () {
    Course::factory()->create([
        'code' => 'SIGC-2026-104',
        'title' => 'Curso Noviembre Primera Quincena',
        'modality' => 'hibrido',
        'status' => CourseStatus::Abierto,
        'start_date' => '2026-11-01',
        'end_date' => '2026-11-10',
        'hours' => 12,
        'total_sessions' => 4,
    ]);
    Course::factory()->create([
        'code' => 'SIGC-2026-105',
        'title' => 'Curso Fin de Mes',
        'modality' => 'presencial',
        'status' => CourseStatus::Abierto,
        'start_date' => '2026-11-22',
        'end_date' => '2026-11-30',
        'hours' => 12,
        'total_sessions' => 4,
    ]);

    $response = $this->getJson(route('api.schedules', ['date' => '2026-11-05']));

    $response->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('schedules.0.code', 'SIGC-2026-104');
});

test('schedules api returns 422 when date filter format is invalid', function () {
    $response = $this->getJson(route('api.schedules', ['date' => '30/11/2026']));

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['date']);
});

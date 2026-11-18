<?php

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('login opens the dashboard with enrollment totals by organizational unit', function () {
    $user = User::factory()->create();
    $course = Course::factory()->create(['modality' => 'presencial', 'total_sessions' => 4]);
    Enrollment::factory()->for($course)->for($user)->create([
        'organizational_unit' => 'Recursos Humanos',
        'attended_sessions' => 3,
    ]);
    Enrollment::factory()->for($course)->create([
        'organizational_unit' => 'Recursos Humanos',
        'status' => 'cancelado',
    ]);

    $response = $this->followingRedirects()->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard')
        ->where('pdpMetrics.unitBreakdown', [
            ['organizational_unit' => 'Recursos Humanos', 'total' => 1],
        ])
        ->where('pdpMetrics.modalityBreakdown', [
            ['modality' => 'presencial', 'total' => 1],
        ])
        ->has('studentEnrollments', 1)
        ->where('studentEnrollments.0.attendance_percentage', 75)
    );
});

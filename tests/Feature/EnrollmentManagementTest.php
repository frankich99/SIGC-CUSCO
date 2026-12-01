<?php

use App\Enums\CourseStatus;
use App\Enums\UserRole;
use App\Models\AttendanceRecord;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;

test('admin and assigned instructor can update enrollment data while acta is open', function () {
    $docente = User::factory()->create(['role' => UserRole::Docente]);
    $course = Course::factory()->create([
        'instructor_id' => $docente->id,
        'status' => CourseStatus::EnCurso,
    ]);
    $enrollment = Enrollment::create([
        'course_id' => $course->id,
        'dni' => '70112233',
        'nombres' => 'LUCIA',
        'paterno' => 'PAREDES',
        'email' => 'lucia@example.com',
        'status' => 'inscrito',
    ]);

    $response = $this->actingAs($docente)->put(route('enrollments.update', $enrollment), [
        'status' => 'en_curso',
        'final_grade' => 16.5,
        'phone' => '984556677',
        'organizational_unit' => 'OTI',
    ]);

    $response->assertRedirect();
    $response->assertSessionHasNoErrors();

    $this->assertDatabaseHas('enrollments', [
        'id' => $enrollment->id,
        'status' => 'en_curso',
        'final_grade' => 16.50,
        'phone' => '984556677',
        'organizational_unit' => 'OTI',
    ]);
});

test('cannot update enrollment when official acta is closed', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $course = Course::factory()->create([
        'status' => CourseStatus::Concluido,
        'acta_closed_at' => now(),
        'acta_closed_by' => $admin->id,
    ]);
    $enrollment = Enrollment::create([
        'course_id' => $course->id,
        'dni' => '70223344',
        'nombres' => 'MARCOS',
        'paterno' => 'SILVA',
        'email' => 'marcos@example.com',
        'status' => 'reprobado',
        'final_grade' => 9.0,
    ]);

    $response = $this->actingAs($admin)->put(route('enrollments.update', $enrollment), [
        'status' => 'en_curso',
        'final_grade' => 18.0,
    ]);

    $response->assertSessionHasErrors(['course']);
    expect((float) $enrollment->fresh()->final_grade)->toBe(9.0);
});

test('unrelated instructor and participant receive 403 on enrollment management endpoints', function (string $method, string $routeName) {
    $ownerDocente = User::factory()->create(['role' => UserRole::Docente]);
    $otherDocente = User::factory()->create(['role' => UserRole::Docente]);
    $participant = User::factory()->create(['role' => UserRole::Participante]);

    $course = Course::factory()->create([
        'instructor_id' => $ownerDocente->id,
        'status' => CourseStatus::EnCurso,
    ]);
    $enrollment = Enrollment::create([
        'course_id' => $course->id,
        'dni' => '70334455',
        'nombres' => 'SOFIA',
        'paterno' => 'TORRES',
        'email' => 'sofia@example.com',
        'status' => 'inscrito',
    ]);

    $payload = $routeName === 'enrollments.update' ? ['status' => 'en_curso'] : [];

    $this->actingAs($otherDocente)
        ->json($method, route($routeName, $enrollment), $payload)
        ->assertForbidden();

    $this->actingAs($participant)
        ->json($method, route($routeName, $enrollment), $payload)
        ->assertForbidden();
})->with([
    'update enrollment' => ['PUT', 'enrollments.update'],
    'quick attendance' => ['POST', 'enrollments.attendance'],
    'destroy enrollment' => ['DELETE', 'enrollments.destroy'],
]);

test('quick attendance increments sequentially up to total_sessions and blocks overflow', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $course = Course::factory()->create([
        'status' => CourseStatus::EnCurso,
        'total_sessions' => 2,
    ]);
    $enrollment = Enrollment::create([
        'course_id' => $course->id,
        'dni' => '70445566',
        'nombres' => 'DARIO',
        'paterno' => 'MENDOZA',
        'email' => 'dario@example.com',
        'status' => 'inscrito',
        'attended_sessions' => 0,
    ]);

    $this->actingAs($admin)->post(route('enrollments.attendance', $enrollment))->assertSessionHas('success');
    $this->actingAs($admin)->post(route('enrollments.attendance', $enrollment))->assertSessionHas('success');

    $third = $this->actingAs($admin)->post(route('enrollments.attendance', $enrollment));
    $third->assertSessionHas('error');

    expect($enrollment->fresh()->attended_sessions)->toBe(2)
        ->and($enrollment->fresh()->status)->toBe('en_curso')
        ->and(AttendanceRecord::where('enrollment_id', $enrollment->id)->count())->toBe(2);
});

test('staff can delete uncertified enrollment but cannot delete one with issued certificate', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $course = Course::factory()->create(['status' => CourseStatus::EnCurso]);

    $deletable = Enrollment::create([
        'course_id' => $course->id,
        'dni' => '70556677',
        'nombres' => 'ELENA',
        'paterno' => 'VEGA',
        'email' => 'elena@example.com',
        'status' => 'inscrito',
    ]);

    $certified = Enrollment::create([
        'course_id' => $course->id,
        'dni' => '70667788',
        'nombres' => 'RAUL',
        'paterno' => 'DIAZ',
        'email' => 'raul@example.com',
        'status' => 'aprobado',
        'certificate_code' => 'CERT-2026-UNSAAC-001-9999',
        'certificate_issued_at' => now(),
    ]);

    $this->actingAs($admin)->delete(route('enrollments.destroy', $deletable))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->assertModelMissing($deletable);

    $this->actingAs($admin)->delete(route('enrollments.destroy', $certified))
        ->assertSessionHasErrors(['enrollment']);

    $this->assertModelExists($certified);
});

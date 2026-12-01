<?php

use App\Enums\CourseStatus;
use App\Enums\UserRole;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\CertificateService;

test('ciudadano puede matricularse en curso abierto con DNI valido', function () {
    $course = Course::factory()->create([
        'status' => CourseStatus::Abierto,
        'capacity' => 10,
    ]);

    $response = $this->post(route('courses.enroll', $course), [
        'dni' => '72345678',
        'nombres' => 'MARIA ISABEL',
        'paterno' => 'JIMENEZ',
        'materno' => 'DIAZ',
        'email' => 'maria.jimenez@gmail.com',
        'phone' => '984123456',
    ]);

    $response->assertSessionHasNoErrors();
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('enrollments', [
        'course_id' => $course->id,
        'dni' => '72345678',
        'nombres' => 'MARIA ISABEL',
        'paterno' => 'JIMENEZ',
        'status' => 'inscrito',
    ]);

    $this->assertDatabaseMissing('users', [
        'email' => 'maria.jimenez@gmail.com',
    ]);
});

test('rechaza matricula si DNI no tiene 8 digitos numericos', function () {
    $course = Course::factory()->create([
        'status' => CourseStatus::Abierto,
        'capacity' => 10,
    ]);

    $response = $this->post(route('courses.enroll', $course), [
        'dni' => '123',
        'nombres' => 'CARLOS',
        'paterno' => 'QUISPE',
        'email' => 'carlos@gmail.com',
    ]);

    $response->assertSessionHasErrors(['dni']);
});

test('no permite matricula en curso cerrado o concluido', function () {
    $course = Course::factory()->create([
        'status' => CourseStatus::Concluido,
        'capacity' => 10,
    ]);

    $response = $this->post(route('courses.enroll', $course), [
        'dni' => '72345679',
        'nombres' => 'LUIS',
        'paterno' => 'MAMANI',
        'email' => 'luis@gmail.com',
    ]);

    $response->assertSessionHasErrors(['dni']);
});

test('no permite matricula si se agoto el aforo de vacantes', function () {
    $course = Course::factory()->create([
        'status' => CourseStatus::Abierto,
        'capacity' => 1,
    ]);

    // Ocupamos la única vacante
    Enrollment::create([
        'course_id' => $course->id,
        'dni' => '70000001',
        'nombres' => 'JUAN',
        'paterno' => 'PEREZ',
        'email' => 'juan@gmail.com',
        'status' => 'inscrito',
    ]);

    // Segundo intento con otra persona
    $response = $this->post(route('courses.enroll', $course), [
        'dni' => '70000002',
        'nombres' => 'ANA',
        'paterno' => 'FLORES',
        'email' => 'ana@gmail.com',
    ]);

    $response->assertSessionHasErrors(['dni']);
});

test('no permite matricula duplicada con el mismo DNI en el mismo curso', function () {
    $course = Course::factory()->create([
        'status' => CourseStatus::Abierto,
        'capacity' => 20,
    ]);

    Enrollment::create([
        'course_id' => $course->id,
        'dni' => '71112223',
        'nombres' => 'ROBERTO',
        'paterno' => 'GOMEZ',
        'email' => 'roberto@gmail.com',
        'status' => 'inscrito',
    ]);

    $response = $this->post(route('courses.enroll', $course), [
        'dni' => '71112223',
        'nombres' => 'ROBERTO',
        'paterno' => 'GOMEZ',
        'email' => 'roberto2@gmail.com',
    ]);

    $response->assertSessionHasErrors(['dni']);
});

test('portal publico de certificados carga correctamente', function () {
    $response = $this->get(route('certificates.index'));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page->component('certificates/Index'));
});

test('ruta alias certificados redirige a certificates', function () {
    $response = $this->get('/certificados');

    $response->assertRedirect(route('certificates.index'));
});

test('api de consulta de certificados retorna registros por DNI', function () {
    $course = Course::factory()->create([
        'code' => 'SIGC-TEST-01',
        'title' => 'Taller de Liderazgo y Gestión',
        'hours' => 30,
    ]);

    $enrollment = Enrollment::create([
        'course_id' => $course->id,
        'dni' => '78901234',
        'nombres' => 'DINA',
        'paterno' => 'PAUCAR',
        'email' => 'dina@example.com',
        'status' => 'aprobado',
        'attended_sessions' => 5,
        'final_grade' => 19,
        'certificate_code' => 'CERT-TEST-78901234',
        'certificate_issued_at' => now(),
    ]);
    $enrollment->update([
        'certificate_hash' => CertificateService::sign($enrollment->load('course')),
    ]);

    $response = $this->getJson('/api/certificates/lookup?dni=78901234');

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'dni' => '78901234',
        ])
        ->assertJsonFragment([
            'course_code' => 'SIGC-TEST-01',
            'course_title' => 'Taller de Liderazgo y Gestión',
            'certificate_code' => 'CERT-TEST-78901234',
            'status' => 'aprobado',
        ]);
});

test('api de consulta de certificados valida formato de 8 digitos', function () {
    $response = $this->getJson('/api/certificates/lookup?dni=123');

    $response->assertStatus(422)
        ->assertJson([
            'success' => false,
        ]);
});

test('rechaza letras en el numero de celular al matricularse', function () {
    $course = Course::factory()->create([
        'status' => CourseStatus::Abierto,
        'capacity' => 10,
    ]);

    $response = $this->post(route('courses.enroll', $course), [
        'dni' => '72345678',
        'nombres' => 'MARIA',
        'paterno' => 'CONDORI',
        'email' => 'maria@unsaac.edu.pe',
        'phone' => '999abc123',
    ]);

    $response->assertSessionHasErrors(['phone']);
});

test('acepta numero de celular valido de 9 digitos iniciando en 9', function () {
    $course = Course::factory()->create([
        'status' => CourseStatus::Abierto,
        'capacity' => 10,
    ]);

    $response = $this->post(route('courses.enroll', $course), [
        'dni' => '72345679',
        'nombres' => 'MARIO',
        'paterno' => 'CONDORI',
        'email' => 'mario@unsaac.edu.pe',
        'phone' => '984123456',
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('enrollments', [
        'dni' => '72345679',
        'phone' => '984123456',
    ]);
});

test('vincula la matricula al usuario autenticado cuando el DNI coincide', function () {
    $user = User::factory()->create([
        'dni' => '71111111',
        'paterno' => 'PEREZ',
        'role' => UserRole::Participante,
    ]);

    $course = Course::factory()->create([
        'status' => CourseStatus::Abierto,
        'capacity' => 10,
    ]);

    $response = $this->actingAs($user)->post(route('courses.enroll', $course), [
        'dni' => '71111111',
        'nombres' => 'IGNORADO',
        'paterno' => 'IGNORADO',
        'email' => 'ignorado@example.com',
    ]);

    $response->assertSessionHasNoErrors();

    $this->assertDatabaseHas('enrollments', [
        'course_id' => $course->id,
        'dni' => '71111111',
        'user_id' => $user->id,
        'email' => $user->email,
    ]);
});

test('rechaza la matricula cuando el DNI no coincide con la cuenta autenticada', function () {
    $user = User::factory()->create([
        'dni' => '71111111',
        'role' => UserRole::Participante,
    ]);

    $course = Course::factory()->create([
        'status' => CourseStatus::Abierto,
        'capacity' => 10,
    ]);

    $response = $this->actingAs($user)->post(route('courses.enroll', $course), [
        'dni' => '72222222',
        'nombres' => 'OTRO',
        'paterno' => 'DISTINTO',
        'email' => 'otro@example.com',
    ]);

    $response->assertSessionHasErrors(['dni']);
    $this->assertDatabaseMissing('enrollments', [
        'course_id' => $course->id,
        'dni' => '72222222',
    ]);
});

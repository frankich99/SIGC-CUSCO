<?php

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('duplicate email shows spanish error message', function () {
    User::factory()->create(['email' => 'duplicado@example.com']);

    $response = $this->post(route('register.store'), [
        'name' => 'Otro Usuario',
        'email' => 'duplicado@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasErrors([
        'email' => 'El correo electrónico ya ha sido registrado.',
    ]);
});

test('registration requires name email and password', function () {
    $response = $this->post(route('register.store'), []);

    $response->assertSessionHasErrors(['name', 'email', 'password']);
    $this->assertGuest();
});

test('registration rejects invalid email format', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'correo-invalido',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasErrors(['email']);
    $this->assertGuest();
});

test('registration rejects password shorter than 8 characters', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'corto@example.com',
        'password' => '1234',
        'password_confirmation' => '1234',
    ]);

    $response->assertSessionHasErrors(['password']);
    $this->assertGuest();
});

test('registration rejects mismatched password confirmation', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'diferente@example.com',
        'password' => 'password123',
        'password_confirmation' => 'otraClave999',
    ]);

    $response->assertSessionHasErrors(['password']);
    $this->assertGuest();
});

test('registration with dni links existing enrollments and allows credential qr access', function () {
    $course = Course::factory()->create(['status' => 'abierto']);
    $enrollment = Enrollment::create([
        'course_id' => $course->id,
        'dni' => '73456789',
        'nombres' => 'ANA',
        'paterno' => 'SOTO',
        'email' => 'ana.soto@example.com',
        'status' => 'inscrito',
    ]);

    $this->post(route('register.store'), [
        'name' => 'Ana Soto',
        'email' => 'ana.soto@example.com',
        'dni' => '73456789',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertRedirect(route('dashboard', absolute: false));

    $user = User::where('email', 'ana.soto@example.com')->firstOrFail();
    expect($user->dni)->toBe('73456789');
    expect($enrollment->fresh()->user_id)->toBe($user->id);

    $this->actingAs($user)
        ->getJson(route('enrollments.credential-qr', $enrollment))
        ->assertForbidden();

    $user->markEmailAsVerified();

    $this->actingAs($user->fresh())
        ->getJson(route('enrollments.credential-qr', $enrollment))
        ->assertOk()
        ->assertJsonPath('code', "INS-{$course->id}-73456789");
});

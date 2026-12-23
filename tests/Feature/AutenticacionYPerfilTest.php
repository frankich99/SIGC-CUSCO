<?php

use App\Enums\EstadoInscripcion;
use App\Enums\RolUsuario;
use App\Models\Curso;
use App\Models\Inscripcion;
use App\Models\Usuario;
use App\Notifications\NotificacionCodigoVerificacionCorreo;
use App\Services\ServicioCodigoVerificacionCorreo;
use App\Services\ServicioRegistroPendiente;
use Illuminate\Auth\Events\Verified;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;

it('no inserta al usuario en la base de datos hasta validar el código de 6 dígitos y vincula inscripciones al verificar', function (): void {
    Notification::fake();

    $curso = Curso::factory()->create();
    $inscripcion = Inscripcion::factory()->for($curso, 'curso')->create([
        'usuario_id' => null,
        'dni' => '74125896',
        'correo' => 'lucia.quispe@mdsj.gob.pe',
        'estado' => EstadoInscripcion::Inscrito->value,
    ]);

    $respuesta = $this->post('/register', [
        'name' => '  Lucía  ',
        'paterno' => '  Quispe  ',
        'materno' => '  Flores  ',
        'email' => '  Lucia.Quispe@MDSJ.GOB.PE  ',
        'dni' => '  74125896  ',
        'password' => 'ClaveSegura#2026',
        'password_confirmation' => 'ClaveSegura#2026',
    ]);

    $respuesta->assertRedirect(route('registro.verificar'));
    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['email' => 'lucia.quispe@mdsj.gob.pe']);
    expect($inscripcion->refresh()->usuario_id)->toBeNull();

    $codigoEmitido = null;
    Notification::assertSentOnDemand(
        NotificacionCodigoVerificacionCorreo::class,
        function (NotificacionCodigoVerificacionCorreo $notificacion, array $canales, AnonymousNotifiable $notificable) use (&$codigoEmitido): bool {
            $codigoEmitido = $notificacion->codigo;

            return $notificable->routeNotificationFor('mail') === 'lucia.quispe@mdsj.gob.pe'
                && preg_match('/^\d{6}$/', $codigoEmitido) === 1;
        },
    );

    expect($codigoEmitido)->toBeString()->toMatch('/^\d{6}$/');

    $this->get(route('registro.verificar'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $pagina) => $pagina
            ->component('auth/VerifyEmail')
            ->where('correoUsuario', 'lucia.quispe@mdsj.gob.pe')
            ->where('modoRegistroPendiente', true),
        );

    $this->post(route('registro.verificar.store'), [
        'codigo' => (string) $codigoEmitido,
    ])->assertRedirect(route('panel', absolute: false).'?verified=1');

    $this->assertAuthenticated();
    $usuario = Usuario::query()->where('email', 'lucia.quispe@mdsj.gob.pe')->firstOrFail();
    expect($usuario->name)->toBe('Lucía');
    expect($usuario->paterno)->toBe('Quispe');
    expect($usuario->materno)->toBe('Flores');
    expect($usuario->dni)->toBe('74125896');
    expect($usuario->rol)->toBe(RolUsuario::Participante);
    expect($usuario->email_verified_at)->not->toBeNull();
    expect(Hash::check('ClaveSegura#2026', $usuario->password))->toBeTrue();
    expect($inscripcion->refresh()->usuario_id)->toBe($usuario->id);
});

it('convierte un DNI en blanco a null durante el registro y permite cancelar sin dejar filas fantasma', function (string $dniEnBlanco): void {
    Notification::fake();

    $correo = 'sin.dni.'.md5($dniEnBlanco).(strlen($dniEnBlanco)).'@mdsj.gob.pe';

    $this->post('/register', [
        'name' => 'Pedro',
        'paterno' => 'Huamán',
        'materno' => 'Condori',
        'email' => $correo,
        'dni' => $dniEnBlanco,
        'password' => 'ClaveSegura#2026',
        'password_confirmation' => 'ClaveSegura#2026',
    ])->assertRedirect(route('registro.verificar'));

    $token = (string) session(ServicioRegistroPendiente::CLAVE_SESION);
    $resumen = app(ServicioRegistroPendiente::class)->obtenerResumen($token);
    expect($resumen)->not->toBeNull();
    expect($resumen['dni'])->toBeNull();
    $this->assertDatabaseMissing('users', ['email' => $correo]);

    $this->post(route('registro.verificar.cancelar'))
        ->assertRedirect(route('register'));

    expect(app(ServicioRegistroPendiente::class)->obtenerResumen($token))->toBeNull();
    $this->assertDatabaseMissing('users', ['email' => $correo]);
})->with([
    'cadena vacía' => [''],
    'solo espacios' => ['   '],
]);

it('rechaza arreglos en paterno y materno durante el registro sin producir error 500', function (): void {
    $this->from('/register')
        ->post('/register', [
            'name' => 'Elena',
            'paterno' => ['arreglo_malicioso'],
            'materno' => ['otro_arreglo'],
            'email' => 'elena.val@mdsj.gob.pe',
            'dni' => '73112233',
            'password' => 'ClaveSegura#2026',
            'password_confirmation' => 'ClaveSegura#2026',
        ])
        ->assertRedirect('/register')
        ->assertSessionHasErrors(['paterno', 'materno']);

    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['email' => 'elena.val@mdsj.gob.pe']);
});

it('valida formato y unicidad del DNI con mensajes en español al registrar una cuenta', function (): void {
    Usuario::factory()->create(['dni' => '70001111']);

    $this->from('/register')
        ->post('/register', [
            'name' => 'Marco',
            'email' => 'marco.formato@mdsj.gob.pe',
            'dni' => '1234ABC',
            'password' => 'ClaveSegura#2026',
            'password_confirmation' => 'ClaveSegura#2026',
        ])
        ->assertSessionHasErrors([
            'dni' => 'El DNI debe contener exactamente 8 dígitos numéricos.',
        ]);

    $this->from('/register')
        ->post('/register', [
            'name' => 'Marco',
            'email' => 'marco.duplicado@mdsj.gob.pe',
            'dni' => '70001111',
            'password' => 'ClaveSegura#2026',
            'password_confirmation' => 'ClaveSegura#2026',
        ])
        ->assertSessionHasErrors([
            'dni' => 'Este DNI ya se encuentra registrado en el sistema.',
        ]);
});

it('no vincula automáticamente una cuenta pendiente ni una inscripción pública con correo distinto', function (): void {
    Notification::fake();

    $curso = Curso::factory()->create();
    $inscripcion = Inscripcion::factory()->for($curso, 'curso')->create([
        'usuario_id' => null,
        'dni' => '75556666',
        'correo' => 'victima@mdsj.gob.pe',
        'estado' => EstadoInscripcion::Inscrito->value,
    ]);

    $this->post('/register', [
        'name' => 'Atacante',
        'paterno' => 'Prueba',
        'materno' => 'Cero',
        'email' => 'atacante@ejemplo.com',
        'dni' => '75556666',
        'password' => 'ClaveSegura#2026',
        'password_confirmation' => 'ClaveSegura#2026',
    ])->assertRedirect(route('registro.verificar'));

    $this->assertDatabaseMissing('users', ['email' => 'atacante@ejemplo.com']);
    expect($inscripcion->refresh()->usuario_id)->toBeNull();
});

it('permite iniciar sesión usando correo electrónico o DNI y rechaza contraseñas incorrectas', function (): void {
    $usuario = Usuario::factory()->create([
        'email' => 'servidor.login@mdsj.gob.pe',
        'dni' => '76667777',
        'password' => 'ClaveValida#2026',
    ]);

    $this->post('/login', [
        'email' => 'servidor.login@mdsj.gob.pe',
        'password' => 'ClaveValida#2026',
    ])->assertRedirect(route('panel', absolute: false));
    $this->assertAuthenticatedAs($usuario);

    $this->post('/logout');
    $this->assertGuest();

    $this->post('/login', [
        'email' => '76667777',
        'password' => 'ClaveValida#2026',
    ])->assertRedirect(route('panel', absolute: false));
    $this->assertAuthenticatedAs($usuario);

    $this->post('/logout');
    $this->assertGuest();

    $this->from('/login')
        ->post('/login', [
            'email' => '76667777',
            'password' => 'ContrasenaIncorrecta',
        ])
        ->assertRedirect('/login')
        ->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('normaliza espacios y mayúsculas en el limitador de tasa de login bloqueando el sexto intento con 429', function (): void {
    Usuario::factory()->create([
        'email' => 'objetivo.throttle@mdsj.gob.pe',
        'password' => 'ClaveCorrecta#2026',
    ]);

    $variantes = [
        '  objetivo.throttle@mdsj.gob.pe  ',
        'objetivo.throttle@mdsj.gob.pe',
        '  OBJETIVO.THROTTLE@mdsj.gob.pe',
        'objetivo.throttle@MDSJ.GOB.PE   ',
        ' objetivo.throttle@mdsj.gob.pe ',
    ];

    foreach ($variantes as $identificador) {
        $this->from('/login')
            ->post('/login', [
                'email' => $identificador,
                'password' => 'ClaveErrada',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');
    }

    $this->post('/login', [
        'email' => '   objetivo.throttle@mdsj.gob.pe   ',
        'password' => 'ClaveErrada',
    ])->assertTooManyRequests();
});

it('reinicia email_verified_at al cambiar el correo en el perfil y lo conserva cuando el correo normalizado no cambia', function (): void {
    $this->freezeTime();

    $usuario = Usuario::factory()->create([
        'name' => 'Sofía',
        'email' => 'sofia.original@mdsj.gob.pe',
        'dni' => '72223333',
        'email_verified_at' => now(),
    ]);

    $fechaVerificacionOriginal = $usuario->email_verified_at;

    $this->actingAs($usuario)
        ->patch(route('profile.update'), [
            'name' => 'Sofía Renovada',
            'email' => '  SOFIA.ORIGINAL@MDSJ.GOB.PE  ',
            'dni' => '72223333',
        ])
        ->assertRedirect(route('profile.edit'));

    $usuario->refresh();
    expect($usuario->name)->toBe('Sofía Renovada');
    expect($usuario->email)->toBe('sofia.original@mdsj.gob.pe');
    expect($usuario->email_verified_at?->equalTo($fechaVerificacionOriginal))->toBeTrue();

    $this->actingAs($usuario)
        ->patch(route('profile.update'), [
            'name' => 'Sofía Renovada',
            'email' => '  Sofia.Nuevo@MDSJ.GOB.PE  ',
            'dni' => '72223333',
        ])
        ->assertRedirect(route('profile.edit'));

    $usuario->refresh();
    expect($usuario->email)->toBe('sofia.nuevo@mdsj.gob.pe');
    expect($usuario->email_verified_at)->toBeNull();
});

it('bloquea cambiar el DNI en el perfil cuando el usuario ya tiene inscripciones vinculadas', function (): void {
    $usuario = Usuario::factory()->create([
        'dni' => '73334444',
        'email' => 'vinculado@mdsj.gob.pe',
    ]);
    $curso = Curso::factory()->create();

    Inscripcion::factory()->for($curso, 'curso')->create([
        'usuario_id' => $usuario->id,
        'dni' => '73334444',
        'correo' => 'vinculado@mdsj.gob.pe',
    ]);

    $this->actingAs($usuario)
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), [
            'name' => $usuario->name,
            'email' => $usuario->email,
            'dni' => '79998888',
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasErrors([
            'dni' => 'No puedes cambiar tu DNI porque ya tienes inscripciones académicas vinculadas. Solicita el cambio a Administración.',
        ]);

    expect($usuario->refresh()->dni)->toBe('73334444');
});

it('vincula inscripciones por DNI únicamente cuando el correo está verificado y coincide sin distinguir mayúsculas', function (): void {
    $cursoUno = Curso::factory()->create();
    $cursoDos = Curso::factory()->create();
    $cursoTres = Curso::factory()->create();
    $duenoPrevio = Usuario::factory()->create();

    $inscripcionCoincidente = Inscripcion::factory()->for($cursoUno, 'curso')->create([
        'usuario_id' => null,
        'dni' => '78889999',
        'correo' => 'TITULAR@MDSJ.GOB.PE',
    ]);
    $inscripcionCorreoDistinto = Inscripcion::factory()->for($cursoDos, 'curso')->create([
        'usuario_id' => null,
        'dni' => '78889999',
        'correo' => 'ajeno@mdsj.gob.pe',
    ]);
    $inscripcionYaVinculada = Inscripcion::factory()->for($cursoTres, 'curso')->create([
        'usuario_id' => $duenoPrevio->id,
        'dni' => '78889999',
        'correo' => 'titular@mdsj.gob.pe',
    ]);

    $usuarioSinVerificar = Usuario::factory()->sinVerificar()->create([
        'dni' => null,
        'email' => 'titular@mdsj.gob.pe',
    ]);

    $this->actingAs($usuarioSinVerificar)
        ->patch(route('profile.update'), [
            'name' => $usuarioSinVerificar->name,
            'email' => $usuarioSinVerificar->email,
            'dni' => '78889999',
        ])
        ->assertRedirect(route('profile.edit'));

    expect($inscripcionCoincidente->refresh()->usuario_id)->toBeNull();
    expect($inscripcionCorreoDistinto->refresh()->usuario_id)->toBeNull();
    expect($inscripcionYaVinculada->refresh()->usuario_id)->toBe($duenoPrevio->id);

    $usuarioSinVerificar->forceFill(['email_verified_at' => now()])->save();

    $this->actingAs($usuarioSinVerificar)
        ->patch(route('profile.update'), [
            'name' => $usuarioSinVerificar->name,
            'email' => $usuarioSinVerificar->email,
            'dni' => '78889999',
        ])
        ->assertRedirect(route('profile.edit'));

    expect($inscripcionCoincidente->refresh()->usuario_id)->toBe($usuarioSinVerificar->id);
    expect($inscripcionCorreoDistinto->refresh()->usuario_id)->toBeNull();
    expect($inscripcionYaVinculada->refresh()->usuario_id)->toBe($duenoPrevio->id);
});

it('impide eliminar al único administrador del sistema', function (): void {
    $unicoAdmin = Usuario::factory()->administrador()->create([
        'password' => 'ClaveAdmin#2026',
    ]);

    $this->actingAs($unicoAdmin)
        ->from(route('profile.edit'))
        ->delete(route('profile.destroy'), [
            'password' => 'ClaveAdmin#2026',
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasErrors([
            'password' => 'No puedes eliminar la única cuenta administradora del sistema. Asigna otro administrador primero.',
        ]);

    $this->assertAuthenticatedAs($unicoAdmin);
    $this->assertDatabaseHas('users', [
        'id' => $unicoAdmin->id,
        'rol' => RolUsuario::Admin->value,
    ]);
});

it('permite eliminar una cuenta administradora cuando existe otro administrador y una cuenta participante invalidando la sesión', function (): void {
    $adminUno = Usuario::factory()->administrador()->create([
        'password' => 'ClaveAdmin#2026',
    ]);
    $adminDos = Usuario::factory()->administrador()->create();

    $this->actingAs($adminUno)->get(route('profile.edit'))->assertOk();
    $tokenAnteriorAdmin = (string) session()->token();
    expect($tokenAnteriorAdmin)->not->toBe('');

    $this->actingAs($adminUno)
        ->delete(route('profile.destroy'), [
            'password' => 'ClaveAdmin#2026',
        ])
        ->assertRedirect('/');

    $this->assertGuest();
    expect(session()->token())->not->toBe($tokenAnteriorAdmin);
    $this->assertDatabaseMissing('users', ['id' => $adminUno->id]);
    $this->assertDatabaseHas('users', ['id' => $adminDos->id]);

    $participante = Usuario::factory()->create([
        'password' => 'ClavePart#2026',
    ]);

    $this->actingAs($participante)
        ->from(route('profile.edit'))
        ->delete(route('profile.destroy'), [
            'password' => 'ClaveIncorrecta',
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasErrors('password');
    $this->assertDatabaseHas('users', ['id' => $participante->id]);

    $this->actingAs($participante)
        ->delete(route('profile.destroy'), [
            'password' => 'ClavePart#2026',
        ])
        ->assertRedirect('/');

    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['id' => $participante->id]);
});

it('exige confirmación de contraseña para acceder a seguridad y actualiza la contraseña con current_password válido', function (): void {
    $this->freezeTime();

    $usuarioSinVerificar = Usuario::factory()->sinVerificar()->create();
    $this->actingAs($usuarioSinVerificar)
        ->get(route('security.edit'))
        ->assertRedirect(route('verification.notice'));

    $usuario = Usuario::factory()->create([
        'password' => 'ClaveActual#2026',
    ]);

    $this->actingAs($usuario)
        ->get(route('security.edit'))
        ->assertRedirect(route('password.confirm'));

    $this->actingAs($usuario)
        ->withSession(['auth.password_confirmed_at' => now()->getTimestamp()])
        ->get(route('security.edit'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $pagina) => $pagina
            ->component('settings/Security')
            ->has('passwordRules')
            ->has('canManageTwoFactor')
            ->has('canManagePasskeys'),
        );

    $this->actingAs($usuario)
        ->from(route('security.edit'))
        ->put('/settings/password', [
            'current_password' => 'ClaveEquivocada',
            'password' => 'NuevaClave#2026',
            'password_confirmation' => 'NuevaClave#2026',
        ])
        ->assertRedirect(route('security.edit'))
        ->assertSessionHasErrors('current_password');

    expect(Hash::check('ClaveActual#2026', $usuario->refresh()->password))->toBeTrue();

    $this->actingAs($usuario)
        ->from(route('security.edit'))
        ->put('/settings/password', [
            'current_password' => 'ClaveActual#2026',
            'password' => 'NuevaClave#2026',
            'password_confirmation' => 'NuevaClave#2026',
        ])
        ->assertRedirect(route('security.edit'))
        ->assertSessionHasNoErrors();

    expect(Hash::check('NuevaClave#2026', $usuario->refresh()->password))->toBeTrue();
});

it('rechaza arreglos en email y dni sin producir HTTP 500 en login y registro', function (): void {
    $this->postJson('/login', [
        'email' => ['atacante@ejemplo.pe'],
        'password' => 'ClaveSegura#2026',
    ])->assertUnprocessable();

    $this->postJson('/register', [
        'name' => 'Prueba',
        'email' => ['atacante@ejemplo.pe'],
        'dni' => ['74125896'],
        'password' => 'ClaveSegura#2026',
        'password_confirmation' => 'ClaveSegura#2026',
    ])->assertUnprocessable();

    $usuario = Usuario::factory()->create();
    $this->actingAs($usuario)
        ->postJson('/user/confirm-password', [
            'password' => ['arreglo'],
        ])
        ->assertUnprocessable();

    $this->postJson('/reset-password', [
        'token' => ['arreglo'],
        'email' => $usuario->email,
        'password' => 'ClaveSegura#2026',
        'password_confirmation' => 'ClaveSegura#2026',
    ])->assertUnprocessable();
});

it('permite a un usuario no verificado acceder a apariencia y eliminar su propia cuenta', function (): void {
    $usuario = Usuario::factory()->sinVerificar()->create([
        'password' => 'ClavePropia#2026',
    ]);

    $this->actingAs($usuario)
        ->get(route('appearance.edit'))
        ->assertOk();

    $this->actingAs($usuario)
        ->delete(route('profile.destroy'), [
            'password' => 'ClavePropia#2026',
        ])
        ->assertRedirect('/');

    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['id' => $usuario->id]);
});

it('reenvía verificación con el nombre real al cambiar correo y vincula inscripciones al dispararse Verified', function (): void {
    Notification::fake();

    $curso = Curso::factory()->create();
    $inscripcion = Inscripcion::factory()->for($curso, 'curso')->create([
        'usuario_id' => null,
        'dni' => '75554444',
        'correo' => 'nuevo.correo@mdsj.gob.pe',
    ]);

    $usuario = Usuario::factory()->create([
        'name' => 'Valeria',
        'dni' => '75554444',
        'email' => 'anterior.correo@mdsj.gob.pe',
    ]);

    $this->actingAs($usuario)
        ->patch(route('profile.update'), [
            'name' => 'Valeria',
            'email' => 'nuevo.correo@mdsj.gob.pe',
            'dni' => '75554444',
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHas('warning');

    expect($usuario->refresh()->email_verified_at)->toBeNull();
    expect($inscripcion->refresh()->usuario_id)->toBeNull();

    Notification::assertSentTo($usuario, NotificacionCodigoVerificacionCorreo::class, function (NotificacionCodigoVerificacionCorreo $notificacion) use ($usuario): bool {
        $correo = $notificacion->toMail($usuario);

        return str_contains((string) $correo->greeting, 'Valeria')
            && preg_match('/^\d{6}$/', $notificacion->codigo) === 1;
    });

    $usuario->forceFill(['email_verified_at' => now()])->save();
    event(new Verified($usuario));

    expect($inscripcion->refresh()->usuario_id)->toBe($usuario->id);
});

it('rota remember_token, invalida otras sesiones y emite flash success al actualizar la contraseña', function (): void {
    $usuario = Usuario::factory()->create([
        'password' => 'ClaveInicial#2026',
        'remember_token' => 'token-anterior-123456',
    ]);

    DB::table((string) config('session.table', 'sessions'))->insert([
        'id' => 'sesion-otro-dispositivo-regresion',
        'user_id' => $usuario->id,
        'ip_address' => '10.0.0.5',
        'user_agent' => 'OtroNavegador',
        'payload' => base64_encode('datos'),
        'last_activity' => now()->getTimestamp(),
    ]);

    $this->actingAs($usuario)
        ->from(route('security.edit'))
        ->put('/settings/password', [
            'current_password' => 'ClaveInicial#2026',
            'password' => 'ClaveNueva#2026',
            'password_confirmation' => 'ClaveNueva#2026',
        ])
        ->assertRedirect(route('security.edit'))
        ->assertSessionHas('success', 'Contraseña actualizada correctamente.');

    expect($usuario->refresh()->remember_token)->not->toBe('token-anterior-123456');
    $this->assertDatabaseMissing((string) config('session.table', 'sessions'), [
        'id' => 'sesion-otro-dispositivo-regresion',
    ]);
});

it('verifica el correo con un código de 6 dígitos, bloquea tras 5 intentos fallidos y no expone atajos de omisión', function (): void {
    Notification::fake();

    $curso = Curso::factory()->create();
    $inscripcion = Inscripcion::factory()->for($curso, 'curso')->create([
        'usuario_id' => null,
        'dni' => '79001122',
        'correo' => 'codigo.real@mdsj.gob.pe',
    ]);

    $usuario = Usuario::factory()->sinVerificar()->create([
        'name' => 'Mateo',
        'dni' => '79001122',
        'email' => 'codigo.real@mdsj.gob.pe',
    ]);

    $this->actingAs($usuario)
        ->get(route('verification.notice'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $pagina) => $pagina
            ->component('auth/VerifyEmail')
            ->where('correoUsuario', 'codigo.real@mdsj.gob.pe')
            ->missing('enlaceVerificacionLocal'),
        );

    $usuario->sendEmailVerificationNotification();

    $codigoEmitido = null;
    Notification::assertSentTo(
        $usuario,
        NotificacionCodigoVerificacionCorreo::class,
        function (NotificacionCodigoVerificacionCorreo $notificacion) use ($usuario, &$codigoEmitido): bool {
            $codigoEmitido = $notificacion->codigo;
            $correo = $notificacion->toMail($usuario);

            return preg_match('/^\d{6}$/', $codigoEmitido) === 1
                && str_contains((string) $correo->subject, $codigoEmitido)
                && str_contains((string) $correo->greeting, 'Mateo');
        },
    );

    expect($codigoEmitido)->toBeString()->toMatch('/^\d{6}$/');

    $this->actingAs($usuario)
        ->from(route('verification.notice'))
        ->post(route('verification.code'), ['codigo' => '12AB'])
        ->assertRedirect(route('verification.notice'))
        ->assertSessionHasErrors('codigo');

    $codigoIncorrecto = $codigoEmitido === '000000' ? '111111' : '000000';

    $this->actingAs($usuario)
        ->from(route('verification.notice'))
        ->post(route('verification.code'), ['codigo' => $codigoIncorrecto])
        ->assertRedirect(route('verification.notice'))
        ->assertSessionHasErrors('codigo');

    expect($usuario->refresh()->hasVerifiedEmail())->toBeFalse();
    expect($inscripcion->refresh()->usuario_id)->toBeNull();

    $this->actingAs($usuario)
        ->post(route('verification.code'), ['codigo' => (string) $codigoEmitido])
        ->assertRedirect(route('panel', absolute: false).'?verified=1');

    expect($usuario->refresh()->hasVerifiedEmail())->toBeTrue();
    expect($inscripcion->refresh()->usuario_id)->toBe($usuario->id);

    // Verifica bloqueo al superar el máximo de intentos fallidos.
    $otroUsuario = Usuario::factory()->sinVerificar()->create([
        'email' => 'intentos.max@mdsj.gob.pe',
    ]);
    $servicio = app(ServicioCodigoVerificacionCorreo::class);
    $codigoOtro = $servicio->emitir($otroUsuario);
    $errado = $codigoOtro === '999999' ? '888888' : '999999';

    for ($intento = 1; $intento <= ServicioCodigoVerificacionCorreo::MAX_INTENTOS; $intento++) {
        $resultado = $servicio->verificar($otroUsuario, $errado);
        expect($resultado['valido'])->toBeFalse();
    }

    expect($servicio->verificar($otroUsuario, $codigoOtro))->toMatchArray([
        'valido' => false,
        'motivo' => 'expirado',
    ]);
});

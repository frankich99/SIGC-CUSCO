<?php

use App\Contracts\ServicioConsultaDni;
use App\DTOs\PersonaDni;
use App\Enums\EstadoAsistencia;
use App\Enums\EstadoCurso;
use App\Enums\EstadoInscripcion;
use App\Enums\RolUsuario;
use App\Models\AvisoCurso;
use App\Models\Curso;
use App\Models\Inscripcion;
use App\Models\RegistroAsistencia;
use App\Models\Usuario;
use App\Notifications\NotificacionParticipanteCurso;
use App\Services\Dni\ServicioDniPeruDevs;
use App\Services\ServicioCertificado;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Channels\MailChannel;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Emite una inscripción aprobada con código y firma HMAC-SHA-256 válida.
 *
 * @param  array<string, mixed>  $atributos
 */
$emitirCertificadoFirmado = static function (Curso $curso, array $atributos = []): Inscripcion {
    $inscripcion = Inscripcion::factory()
        ->for($curso, 'curso')
        ->aprobado(17.5, 4)
        ->create($atributos);

    $inscripcion->setRelation('curso', $curso);
    $inscripcion->codigo_certificado = ServicioCertificado::generarCodigoCertificado($inscripcion);
    $inscripcion->hash_certificado = ServicioCertificado::firmar($inscripcion);
    $inscripcion->certificado_emitido_en = now();
    $inscripcion->save();

    return $inscripcion;
};

/*
|--------------------------------------------------------------------------
| ControladorDni
|--------------------------------------------------------------------------
*/

it('rechaza consultas de DNI con formato inválido sin invocar al proveedor externo', function (string $dniInvalido): void {
    $this->mock(ServicioConsultaDni::class, function ($mock): void {
        $mock->shouldNotReceive('buscar');
    });

    $this->getJson(route('dni.consultar', ['dni' => $dniInvalido]))
        ->assertStatus(422)
        ->assertJson([
            'exito' => false,
            'datos' => null,
            'mensaje' => 'El DNI debe contener exactamente 8 dígitos numéricos.',
        ]);
})->with([
    '7 dígitos' => ['1234567'],
    '9 dígitos' => ['123456789'],
    'alfanumérico' => ['7123456A'],
]);

it('retorna 404 cuando el proveedor de DNI no encuentra coincidencias', function (): void {
    $this->mock(ServicioConsultaDni::class, function ($mock): void {
        $mock->shouldReceive('buscar')
            ->once()
            ->with('71234567')
            ->andReturnNull();
    });

    $this->getJson(route('dni.consultar', ['dni' => '71234567']))
        ->assertNotFound()
        ->assertJson([
            'exito' => false,
            'datos' => null,
            'mensaje' => 'No se encontraron datos para el DNI ingresado.',
        ]);
});

it('retorna 503 con mensaje claro cuando PeruDevs reporta saldo o créditos agotados', function (): void {
    $servicio = Mockery::mock(ServicioDniPeruDevs::class);
    $servicio->shouldReceive('buscar')->once()->with('74056499')->andReturnNull();
    $servicio->shouldReceive('ultimoErrorProveedor')->once()->andReturn('sin_fondos');
    $this->app->instance(ServicioConsultaDni::class, $servicio);

    $this->getJson(route('dni.consultar', ['dni' => '74056499']))
        ->assertStatus(503)
        ->assertJson([
            'exito' => false,
            'datos' => null,
            'mensaje' => 'El servicio RENIEC no tiene créditos disponibles en este momento. Ingresa tus nombres y apellidos manualmente.',
        ]);
});

it('retorna 200 con los datos normalizados del ciudadano cuando el DNI existe', function (): void {
    $persona = new PersonaDni(
        dni: '74125896',
        nombres: 'MARIA ELENA',
        apellidoPaterno: 'QUISPE',
        apellidoMaterno: 'HUAMAN',
        nombreCompleto: 'QUISPE HUAMAN MARIA ELENA',
    );

    $this->mock(ServicioConsultaDni::class, function ($mock) use ($persona): void {
        $mock->shouldReceive('buscar')
            ->once()
            ->with('74125896')
            ->andReturn($persona);
    });

    $this->getJson(route('dni.consultar', ['dni' => '74125896']))
        ->assertOk()
        ->assertJson([
            'exito' => true,
            'datos' => [
                'dni' => '74125896',
                'nombres' => 'MARIA ELENA',
                'apellido_paterno' => 'QUISPE',
                'apellido_materno' => 'HUAMAN',
                'paterno' => 'QUISPE',
                'materno' => 'HUAMAN',
                'nombre_completo' => 'QUISPE HUAMAN MARIA ELENA',
            ],
            'mensaje' => 'Datos obtenidos correctamente.',
        ]);
});

it('aplica el límite de tasa consulta-dni de 15 peticiones por minuto por IP', function (): void {
    $ipPrueba = '203.0.113.77';
    RateLimiter::clear($ipPrueba);
    RateLimiter::clear('dni-hora|'.$ipPrueba);
    $this->freezeTime();

    $persona = new PersonaDni(
        dni: '70123456',
        nombres: 'JUAN',
        apellidoPaterno: 'PEREZ',
        apellidoMaterno: 'SOTO',
        nombreCompleto: 'PEREZ SOTO JUAN',
    );

    $this->mock(ServicioConsultaDni::class, function ($mock) use ($persona): void {
        $mock->shouldReceive('buscar')
            ->times(16)
            ->with('70123456')
            ->andReturn($persona);
    });

    for ($intento = 1; $intento <= 15; $intento++) {
        $this->withServerVariables(['REMOTE_ADDR' => $ipPrueba])
            ->getJson(route('dni.consultar', ['dni' => '70123456']))
            ->assertOk();
    }

    $this->withServerVariables(['REMOTE_ADDR' => $ipPrueba])
        ->getJson(route('dni.consultar', ['dni' => '70123456']))
        ->assertStatus(429);

    $this->travel(61)->seconds();

    $this->withServerVariables(['REMOTE_ADDR' => $ipPrueba])
        ->getJson(route('dni.consultar', ['dni' => '70123456']))
        ->assertOk();
});

/*
|--------------------------------------------------------------------------
| ControladorSgd
|--------------------------------------------------------------------------
*/

it('deniega el acceso al legajo SGD con 401 sin credenciales válidas o con rol participante', function (string $escenario): void {
    config(['services.sigc.sgd_token' => $escenario === 'token vacío en servidor' ? '' : 'token-sgd-secreto-2026']);

    $cliente = match ($escenario) {
        'Bearer incorrecto' => $this->withToken('token-invalido'),
        'X-SGD-Token incorrecto' => $this->withHeader('X-SGD-Token', 'token-invalido'),
        'participante autenticado' => $this->actingAs(Usuario::factory()->create()),
        'token vacío en servidor' => $this->withToken('cualquier-token'),
        default => $this,
    };

    $cliente->getJson(route('api.sgd.servidores', ['dni' => '74556677']))
        ->assertUnauthorized()
        ->assertJson([
            'exito' => false,
            'mensaje' => 'No autorizado para consultar el legajo SGD del servidor.',
        ]);
})->with([
    'sin autenticación ni token' => ['sin token'],
    'Bearer incorrecto' => ['Bearer incorrecto'],
    'X-SGD-Token incorrecto' => ['X-SGD-Token incorrecto'],
    'participante autenticado' => ['participante autenticado'],
    'token vacío en servidor' => ['token vacío en servidor'],
]);

it('retorna 422 cuando el DNI consultado en el endpoint SGD no tiene 8 dígitos', function (): void {
    config(['services.sigc.sgd_token' => 'token-sgd-secreto-2026']);

    $this->withToken('token-sgd-secreto-2026')
        ->getJson(route('api.sgd.servidores', ['dni' => '12345']))
        ->assertStatus(422)
        ->assertJson([
            'exito' => false,
            'mensaje' => 'El DNI debe contener exactamente 8 dígitos.',
        ]);
});

it('autoriza el legajo SGD mediante Bearer, X-SGD-Token y rol administrador', function (string $metodo) use ($emitirCertificadoFirmado): void {
    config(['services.sigc.sgd_token' => 'token-sgd-secreto-2026']);
    $admin = Usuario::factory()->administrador()->create();
    $cursoUno = Curso::factory()->actaCerrada($admin)->create(['codigo' => 'SGD-001', 'horas' => 20]);
    $cursoDos = Curso::factory()->actaCerrada($admin)->create(['codigo' => 'SGD-002', 'horas' => 30]);

    $emitirCertificadoFirmado($cursoUno, ['dni' => '74556677', 'unidad_organica' => 'Gerencia de TI', 'cargo' => 'Analista']);
    $emitirCertificadoFirmado($cursoDos, ['dni' => '74556677', 'unidad_organica' => 'Gerencia de TI', 'cargo' => 'Analista']);

    $cliente = match ($metodo) {
        'bearer' => $this->withToken('token-sgd-secreto-2026'),
        'header' => $this->withHeader('X-SGD-Token', 'token-sgd-secreto-2026'),
        'admin' => $this->actingAs($admin),
    };

    $cliente->getJson(route('api.sgd.servidores', ['dni' => '74556677']))
        ->assertOk()
        ->assertJson([
            'exito' => true,
            'dni' => '74556677',
            'unidad_organica' => 'Gerencia de TI',
            'cargo' => 'Analista',
            'total_horas_acreditadas' => 50,
            'cantidad_certificados' => 2,
        ])
        ->assertJsonCount(2, 'registros');
})->with([
    'token Bearer' => ['bearer'],
    'cabecera X-SGD-Token' => ['header'],
    'sesión administrador' => ['admin'],
]);

it('restringe el legajo SGD de un docente únicamente a los certificados de sus propios cursos', function () use ($emitirCertificadoFirmado): void {
    config(['services.sigc.sgd_token' => 'token-sgd-secreto-2026']);
    $docenteA = Usuario::factory()->docente()->create();
    $docenteB = Usuario::factory()->docente()->create();

    $cursoDocenteA = Curso::factory()->for($docenteA, 'docente')->actaCerrada($docenteA)->create([
        'codigo' => 'SGD-DOC-A',
        'horas' => 24,
    ]);
    $cursoDocenteB = Curso::factory()->for($docenteB, 'docente')->actaCerrada($docenteB)->create([
        'codigo' => 'SGD-DOC-B',
        'horas' => 36,
    ]);

    $emitirCertificadoFirmado($cursoDocenteA, ['dni' => '74556688']);
    $emitirCertificadoFirmado($cursoDocenteB, ['dni' => '74556688']);

    $respuesta = $this->actingAs($docenteA)
        ->getJson(route('api.sgd.servidores', ['dni' => '74556688']));

    $respuesta->assertOk()
        ->assertJson([
            'exito' => true,
            'dni' => '74556688',
            'total_horas_acreditadas' => 24,
            'cantidad_certificados' => 1,
        ])
        ->assertJsonCount(1, 'registros')
        ->assertJsonPath('registros.0.codigo_curso', 'SGD-DOC-A');
});

it('filtra certificados con firma HMAC adulterada o inscripciones canceladas en el legajo SGD', function () use ($emitirCertificadoFirmado): void {
    $admin = Usuario::factory()->administrador()->create();
    $cursoValidoUno = Curso::factory()->actaCerrada($admin)->create(['codigo' => 'SGD-VAL-1', 'horas' => 20]);
    $cursoValidoDos = Curso::factory()->actaCerrada($admin)->create(['codigo' => 'SGD-VAL-2', 'horas' => 40]);
    $cursoAdulterado = Curso::factory()->actaCerrada($admin)->create(['codigo' => 'SGD-FAKE-1', 'horas' => 100]);
    $cursoCancelado = Curso::factory()->actaCerrada($admin)->create(['codigo' => 'SGD-CANC-1', 'horas' => 50]);

    $emitirCertificadoFirmado($cursoValidoUno, ['dni' => '76001122']);
    $emitirCertificadoFirmado($cursoValidoDos, ['dni' => '76001122']);

    $adulterado = $emitirCertificadoFirmado($cursoAdulterado, ['dni' => '76001122']);
    $adulterado->update(['hash_certificado' => str_repeat('a', 64)]);

    $cancelado = $emitirCertificadoFirmado($cursoCancelado, ['dni' => '76001122']);
    $cancelado->update(['estado' => EstadoInscripcion::Cancelado->value]);

    $respuesta = $this->actingAs($admin)
        ->getJson(route('api.sgd.servidores', ['dni' => '76001122']));

    $respuesta->assertOk()
        ->assertJson([
            'exito' => true,
            'total_horas_acreditadas' => 60,
            'cantidad_certificados' => 2,
        ])
        ->assertJsonCount(2, 'registros');

    $codigos = collect($respuesta->json('registros'))->pluck('codigo_curso')->all();
    expect($codigos)
        ->toContain('SGD-VAL-1', 'SGD-VAL-2')
        ->not->toContain('SGD-FAKE-1', 'SGD-CANC-1');
});

/*
|--------------------------------------------------------------------------
| ControladorNotificacionCurso
|--------------------------------------------------------------------------
*/

it('deduplica destinatarios por usuario y correo en minúsculas, omite cancelados y no desvía avisos por DNI coincidente', function (): void {
    Notification::fake();

    $docente = Usuario::factory()->docente()->create();
    $curso = Curso::factory()->for($docente, 'docente')->create(['codigo' => 'NOTIF-01']);

    $usuarioVinculado = Usuario::factory()->create(['email' => 'ana.quispe@unsaac.edu.pe']);
    $usuarioCancelado = Usuario::factory()->create(['email' => 'cancelado@unsaac.edu.pe']);
    $usuarioTerceroMismoDni = Usuario::factory()->create([
        'dni' => '73998877',
        'email' => 'tercero@unsaac.edu.pe',
    ]);

    Inscripcion::factory()->for($curso, 'curso')->create([
        'usuario_id' => $usuarioVinculado->id,
        'correo' => 'ana.quispe@unsaac.edu.pe',
        'estado' => EstadoInscripcion::Inscrito->value,
    ]);
    Inscripcion::factory()->for($curso, 'curso')->create([
        'usuario_id' => $usuarioVinculado->id,
        'correo' => 'otra-copia@unsaac.edu.pe',
        'estado' => EstadoInscripcion::EnCurso->value,
    ]);
    Inscripcion::factory()->for($curso, 'curso')->create([
        'usuario_id' => null,
        'correo' => 'ANA.QUISPE@UNSAAC.EDU.PE',
        'estado' => EstadoInscripcion::Inscrito->value,
    ]);
    Inscripcion::factory()->for($curso, 'curso')->cancelado()->create([
        'usuario_id' => $usuarioCancelado->id,
        'correo' => 'cancelado@unsaac.edu.pe',
    ]);
    Inscripcion::factory()->for($curso, 'curso')->create([
        'usuario_id' => null,
        'dni' => $usuarioTerceroMismoDni->dni,
        'correo' => 'EXTERNO@Ejemplo.PE',
        'estado' => EstadoInscripcion::Inscrito->value,
    ]);
    Inscripcion::factory()->for($curso, 'curso')->create([
        'usuario_id' => null,
        'correo' => 'externo@ejemplo.pe',
        'estado' => EstadoInscripcion::Inscrito->value,
    ]);

    $this->actingAs($docente)
        ->from(route('cursos.mostrar', $curso))
        ->post(route('cursos.notificaciones.guardar', $curso), [
            'tipo' => AvisoCurso::TIPO_RECORDATORIO,
            'titulo' => 'Inicio de sesiones',
            'mensaje' => 'Recuerden asistir con 10 minutos de anticipación.',
        ])
        ->assertRedirect(route('cursos.mostrar', $curso))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('avisos_curso', [
        'curso_id' => $curso->id,
        'enviado_por' => $docente->id,
        'tipo' => AvisoCurso::TIPO_RECORDATORIO,
        'titulo' => 'Inicio de sesiones',
        'cantidad_destinatarios' => 2,
    ]);

    Notification::assertSentToTimes($usuarioVinculado, NotificacionParticipanteCurso::class, 2);
    Notification::assertSentTo(
        $usuarioVinculado,
        NotificacionParticipanteCurso::class,
        fn (NotificacionParticipanteCurso $notificacion, array $canales): bool => $canales === ['database'],
    );
    Notification::assertSentTo(
        $usuarioVinculado,
        NotificacionParticipanteCurso::class,
        fn (NotificacionParticipanteCurso $notificacion, array $canales): bool => $canales === ['mail'],
    );

    Notification::assertNothingSentTo($usuarioCancelado);
    Notification::assertNothingSentTo($usuarioTerceroMismoDni);

    Notification::assertSentOnDemandTimes(NotificacionParticipanteCurso::class, 1);
    Notification::assertSentOnDemand(
        NotificacionParticipanteCurso::class,
        fn (NotificacionParticipanteCurso $notificacion, array $canales, AnonymousNotifiable $notificable): bool => $canales === ['mail']
            && ($notificable->routes['mail'] ?? null) === 'externo@ejemplo.pe',
    );
});

it('conserva una única notificación interna cuando el canal de correo lanza una excepción', function (): void {
    $docente = Usuario::factory()->docente()->create();
    $participante = Usuario::factory()->create();
    $curso = Curso::factory()->for($docente, 'docente')->create(['codigo' => 'NOTIF-SMTP-FAIL']);

    Inscripcion::factory()->for($curso, 'curso')->create([
        'usuario_id' => $participante->id,
        'correo' => $participante->email,
        'estado' => EstadoInscripcion::Inscrito->value,
    ]);

    $this->mock(MailChannel::class, function ($mock): void {
        $mock->shouldReceive('send')
            ->once()
            ->andThrow(new RuntimeException('Fallo SMTP simulado'));
    });

    $this->actingAs($docente)
        ->from(route('cursos.mostrar', $curso))
        ->post(route('cursos.notificaciones.guardar', $curso), [
            'tipo' => AvisoCurso::TIPO_AVISO,
            'titulo' => 'Cambio de aula',
            'mensaje' => 'La sesión se realizará en el auditorio principal.',
        ])
        ->assertRedirect(route('cursos.mostrar', $curso))
        ->assertSessionHas('success');

    expect($participante->notifications()->count())->toBe(1);
    $this->assertDatabaseHas('avisos_curso', [
        'curso_id' => $curso->id,
        'cantidad_destinatarios' => 1,
    ]);
});

it('ignora identificadores no UUID sin error 500 y no marca notificaciones de otro usuario', function (): void {
    $usuario = Usuario::factory()->create();
    $otroUsuario = Usuario::factory()->create();

    $notificacionPropia = $usuario->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => NotificacionParticipanteCurso::class,
        'data' => ['titulo' => 'Propia', 'mensaje' => 'Detalle'],
        'read_at' => null,
    ]);

    $notificacionAjena = $otroUsuario->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => NotificacionParticipanteCurso::class,
        'data' => ['titulo' => 'Ajena', 'mensaje' => 'Detalle'],
        'read_at' => null,
    ]);

    $this->actingAs($usuario)
        ->postJson(route('notificaciones.leer', ['notificacion' => 'id-no-uuid-123']))
        ->assertOk()
        ->assertJson(['exito' => true]);

    $this->actingAs($usuario)
        ->postJson(route('notificaciones.leer', ['notificacion' => $notificacionAjena->id]))
        ->assertOk()
        ->assertJson(['exito' => true]);

    expect($notificacionAjena->fresh()?->read_at)->toBeNull();
    expect($notificacionPropia->fresh()?->read_at)->toBeNull();
});

it('marca como leída una notificación propia y marca todas las pendientes de forma atómica sin afectar a terceros', function (): void {
    $usuario = Usuario::factory()->create();
    $otroUsuario = Usuario::factory()->create();

    $primera = $usuario->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => NotificacionParticipanteCurso::class,
        'data' => ['titulo' => 'Aviso 1'],
        'read_at' => null,
    ]);
    $segunda = $usuario->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => NotificacionParticipanteCurso::class,
        'data' => ['titulo' => 'Aviso 2'],
        'read_at' => null,
    ]);
    $tercera = $usuario->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => NotificacionParticipanteCurso::class,
        'data' => ['titulo' => 'Aviso 3'],
        'read_at' => null,
    ]);
    $ajena = $otroUsuario->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => NotificacionParticipanteCurso::class,
        'data' => ['titulo' => 'Aviso ajeno'],
        'read_at' => null,
    ]);

    $this->actingAs($usuario)
        ->postJson(route('notificaciones.leer', ['notificacion' => $primera->id]))
        ->assertOk()
        ->assertJson(['exito' => true]);

    expect($primera->fresh()?->read_at)->not->toBeNull();
    expect($usuario->unreadNotifications()->count())->toBe(2);

    $this->actingAs($usuario)
        ->postJson(route('notificaciones.leer-todas'))
        ->assertOk()
        ->assertJson(['exito' => true]);

    expect($segunda->fresh()?->read_at)->not->toBeNull();
    expect($tercera->fresh()?->read_at)->not->toBeNull();
    expect($usuario->unreadNotifications()->count())->toBe(0);
    expect($ajena->fresh()?->read_at)->toBeNull();
});

it('protege la creación y eliminación de avisos por propiedad del curso', function (): void {
    $docenteA = Usuario::factory()->docente()->create();
    $docenteB = Usuario::factory()->docente()->create();
    $cursoA = Curso::factory()->for($docenteA, 'docente')->create();
    $cursoB = Curso::factory()->for($docenteB, 'docente')->create();
    $avisoCursoB = AvisoCurso::factory()->for($cursoB, 'curso')->create();

    $this->actingAs($docenteB)
        ->post(route('cursos.notificaciones.guardar', $cursoA), [
            'tipo' => AvisoCurso::TIPO_AVISO,
            'titulo' => 'Intento no autorizado',
            'mensaje' => 'No debería poder publicar en otro curso.',
        ])
        ->assertForbidden();

    $this->actingAs($docenteA)
        ->delete(route('cursos.notificaciones.eliminar', [$cursoA, $avisoCursoB]))
        ->assertNotFound();

    $this->assertDatabaseHas('avisos_curso', ['id' => $avisoCursoB->id]);
});

/*
|--------------------------------------------------------------------------
| ControladorReporteCurso
|--------------------------------------------------------------------------
*/

it('exporta asistencia y acta en CSV UTF-8 BOM con delimitador punto y coma y sin inscripciones canceladas', function (): void {
    $docente = Usuario::factory()->docente()->create();
    $curso = Curso::factory()->for($docente, 'docente')->create([
        'codigo' => 'REP-CSV-01',
        'total_sesiones' => 2,
    ]);

    $activo = Inscripcion::factory()->for($curso, 'curso')->aprobado(16.0, 2)->create([
        'dni' => '70112233',
        'nombres' => 'LUCIA',
        'paterno' => 'TORRES',
        'materno' => 'VEGA',
        'correo' => 'lucia@unsaac.edu.pe',
    ]);
    RegistroAsistencia::factory()->for($curso, 'curso')->for($activo, 'inscripcion')->create([
        'numero_sesion' => 1,
        'estado' => EstadoAsistencia::Presente->value,
        'minutos_presente' => 90,
        'minutos_asistidos' => 90,
    ]);

    Inscripcion::factory()->for($curso, 'curso')->cancelado()->create([
        'dni' => '79998888',
        'nombres' => 'CANCELADO',
        'paterno' => 'OMITIDO',
        'correo' => 'omitido@unsaac.edu.pe',
    ]);

    $respuestaAsistencia = $this->actingAs($docente)
        ->get(route('cursos.reportes.asistencia-csv', $curso));

    $respuestaAsistencia->assertOk();
    $respuestaAsistencia->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    $contenidoAsistencia = (string) $respuestaAsistencia->getContent();
    expect($contenidoAsistencia)
        ->toStartWith("\xEF\xBB\xBF")
        ->toContain('Nro;DNI;')
        ->toContain('"Sesión 1";"Sesión 2"')
        ->toContain('1.50')
        ->toContain('70112233')
        ->not->toContain('79998888')
        ->not->toContain('omitido@unsaac.edu.pe');

    $respuestaActa = $this->actingAs($docente)
        ->get(route('cursos.reportes.acta-csv', $curso));

    $respuestaActa->assertOk();
    $respuestaActa->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    $contenidoActa = (string) $respuestaActa->getContent();
    expect($contenidoActa)
        ->toStartWith("\xEF\xBB\xBF")
        ->toContain('Nro;DNI;')
        ->toContain('16.0')
        ->toContain('70112233')
        ->not->toContain('79998888')
        ->not->toContain('CANCELADO');
});

it('neutraliza fórmulas CSV peligrosas incluyendo aquellas precedidas por espacios en blanco', function (): void {
    $docente = Usuario::factory()->docente()->create();
    $curso = Curso::factory()->for($docente, 'docente')->create(['codigo' => 'REP-CWE-1236']);

    Inscripcion::factory()->for($curso, 'curso')->create([
        'dni' => '70223344',
        'nombres' => 'JUAN',
        'paterno' => 'PEREZ',
        'materno' => 'LOPEZ',
        'correo' => ' =SUM(1,2)',
        'telefono' => ' +1+1',
        'codigo_certificado' => ' -2+3',
        'estado' => EstadoInscripcion::Inscrito->value,
    ]);

    $contenidoAsistencia = (string) $this->actingAs($docente)
        ->get(route('cursos.reportes.asistencia-csv', $curso))
        ->assertOk()
        ->getContent();

    expect($contenidoAsistencia)
        ->toContain("' =SUM(1,2)")
        ->toContain("' +1+1");

    $contenidoActa = (string) $this->actingAs($docente)
        ->get(route('cursos.reportes.acta-csv', $curso))
        ->assertOk()
        ->getContent();

    expect($contenidoActa)
        ->toContain("' =SUM(1,2)")
        ->toContain("' -2+3");
});

it('calcula tasa_aprobacion sobre evaluados en reporteActa de manera consistente con ControladorPanel', function (): void {
    $docente = Usuario::factory()->docente()->create();
    $curso = Curso::factory()->for($docente, 'docente')->create([
        'codigo' => 'REP-ACTA-01',
        'total_sesiones' => 4,
    ]);

    Inscripcion::factory()->for($curso, 'curso')->aprobado(16.0, 4)->create();
    Inscripcion::factory()->for($curso, 'curso')->reprobado(8.0, 1)->count(2)->create();
    Inscripcion::factory()->for($curso, 'curso')->enCurso(2)->count(3)->create();
    Inscripcion::factory()->for($curso, 'curso')->cancelado()->create();

    $respuestaActa = $this->actingAs($docente)
        ->get(route('cursos.reportes.acta', $curso));

    $respuestaActa->assertOk();
    $respuestaActa->assertInertia(fn ($pagina) => $pagina
        ->component('cursos/reportes/ActaOficial')
        ->where('estadisticas.total_inscritos', 6)
        ->where('estadisticas.cantidad_aprobados', 1)
        ->where('estadisticas.cantidad_reprobados', 2)
        ->where('estadisticas.cantidad_en_progreso', 3)
        ->where('estadisticas.tasa_aprobacion', 33.3),
    );

    $respuestaPanel = $this->actingAs($docente)->get(route('panel'));
    $respuestaPanel->assertOk();
    $respuestaPanel->assertInertia(fn ($pagina) => $pagina
        ->where('metricas_reporte.cantidad_aprobados', 1)
        ->where('metricas_reporte.cantidad_reprobados', 2)
        ->where('metricas_reporte.cantidad_en_progreso', 3)
        ->where('metricas_reporte.tasa_aprobacion', 33.3),
    );
});

/*
|--------------------------------------------------------------------------
| ControladorUsuario
|--------------------------------------------------------------------------
*/

it('restringe el listado y la actualización de roles exclusivamente a administradores', function (string $rol): void {
    $usuario = match ($rol) {
        'docente' => Usuario::factory()->docente()->create(),
        default => Usuario::factory()->create(),
    };
    $objetivo = Usuario::factory()->create();

    $this->actingAs($usuario)
        ->get(route('usuarios.indice'))
        ->assertForbidden();

    $this->actingAs($usuario)
        ->put(route('usuarios.actualizar-rol', $objetivo), ['rol' => RolUsuario::Docente->value])
        ->assertForbidden();
})->with([
    'docente' => ['docente'],
    'participante' => ['participante'],
]);

it('filtra usuarios por búsqueda y rol manteniendo estadísticas globales agrupadas', function (): void {
    $admin = Usuario::factory()->administrador()->create([
        'name' => 'Elena',
        'paterno' => 'Rojas',
        'email' => 'elena.rojas@unsaac.edu.pe',
    ]);
    Usuario::factory()->docente()->create([
        'name' => 'Carlos',
        'paterno' => 'Mendoza',
        'dni' => '71112222',
        'email' => 'carlos.mendoza@unsaac.edu.pe',
    ]);
    Usuario::factory()->docente()->create([
        'name' => 'Rosa',
        'paterno' => 'Salazar',
        'email' => 'rosa.salazar@unsaac.edu.pe',
    ]);
    Usuario::factory()->count(2)->create();

    $respuesta = $this->actingAs($admin)
        ->get(route('usuarios.indice', [
            'busqueda' => '71112222',
            'rol' => RolUsuario::Docente->value,
        ]));

    $respuesta->assertOk();
    $respuesta->assertInertia(fn ($pagina) => $pagina
        ->component('usuarios/Indice')
        ->where('filtros.busqueda', '71112222')
        ->where('filtros.rol', 'docente')
        ->where('estadisticas.total', 5)
        ->where('estadisticas.administradores', 1)
        ->where('estadisticas.docentes', 2)
        ->where('estadisticas.participantes', 2)
        ->has('usuarios.data', 1)
        ->where('usuarios.data.0.dni', '71112222'),
    );
});

it('actualiza el rol mediante el enum RolUsuario y rechaza roles inválidos', function (): void {
    $admin = Usuario::factory()->administrador()->create();
    $participante = Usuario::factory()->create();

    $this->actingAs($admin)
        ->from(route('usuarios.indice'))
        ->put(route('usuarios.actualizar-rol', $participante), ['rol' => 'superadmin'])
        ->assertRedirect(route('usuarios.indice'))
        ->assertSessionHasErrors(['rol']);

    $this->actingAs($admin)
        ->from(route('usuarios.indice'))
        ->put(route('usuarios.actualizar-rol', $participante), ['rol' => RolUsuario::Docente->value])
        ->assertRedirect(route('usuarios.indice'))
        ->assertSessionHas('success');

    expect($participante->fresh()?->rol)->toBe(RolUsuario::Docente);
});

it('impide la autodegradación del único administrador y la permite si existe otro administrador', function (): void {
    $unicoAdmin = Usuario::factory()->administrador()->create();

    $this->actingAs($unicoAdmin)
        ->from(route('usuarios.indice'))
        ->put(route('usuarios.actualizar-rol', $unicoAdmin), ['rol' => RolUsuario::Docente->value])
        ->assertRedirect(route('usuarios.indice'))
        ->assertSessionHas('error');

    expect($unicoAdmin->fresh()?->rol)->toBe(RolUsuario::Admin);

    Usuario::factory()->administrador()->create();

    $this->actingAs($unicoAdmin)
        ->from(route('usuarios.indice'))
        ->put(route('usuarios.actualizar-rol', $unicoAdmin), ['rol' => RolUsuario::Docente->value])
        ->assertRedirect(route('usuarios.indice'))
        ->assertSessionHas('success');

    expect($unicoAdmin->fresh()?->rol)->toBe(RolUsuario::Docente);
});

/*
|--------------------------------------------------------------------------
| ControladorHorarioCurso
|--------------------------------------------------------------------------
*/

it('devuelve horarios en JSON aplicando filtros de búsqueda, modalidad, estado y fecha', function (): void {
    $cursoCoincidente = Curso::factory()->virtual('https://meet.google.com/sigc-seguridad')->enCurso()->create([
        'codigo' => 'HOR-SEC-01',
        'titulo' => 'Ciberseguridad Aplicada',
        'fecha_inicio' => '2026-05-10',
        'fecha_fin' => '2026-05-20',
    ]);
    Inscripcion::factory()->for($cursoCoincidente, 'curso')->count(2)->create();
    Inscripcion::factory()->for($cursoCoincidente, 'curso')->cancelado()->create();

    Curso::factory()->create([
        'codigo' => 'HOR-PRE-02',
        'titulo' => 'Gestión Pública',
        'modalidad' => 'presencial',
        'estado' => EstadoCurso::Abierto,
        'fecha_inicio' => '2026-06-01',
        'fecha_fin' => '2026-06-15',
    ]);

    $respuesta = $this->getJson(route('api.horarios', [
        'busqueda' => 'Ciberseguridad',
        'modalidad' => 'virtual',
        'estado' => EstadoCurso::EnCurso->value,
        'fecha' => '2026-05-15',
    ]));

    $respuesta->assertOk()
        ->assertJson([
            'exito' => true,
            'total' => 1,
            'filtros' => [
                'busqueda' => 'Ciberseguridad',
                'modalidad' => 'virtual',
                'estado' => 'en_curso',
                'fecha' => '2026-05-15',
            ],
        ])
        ->assertJsonCount(1, 'horarios')
        ->assertJsonPath('horarios.0.codigo', 'HOR-SEC-01')
        ->assertJsonPath('horarios.0.inscripciones_count', 2);
});

it('retorna 422 en JSON sin error de servidor cuando el parámetro fecha tiene formato inválido', function (string $fechaInvalida): void {
    $this->getJson(route('api.horarios', ['fecha' => $fechaInvalida]))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['fecha']);
})->with([
    'texto libre' => ['no-es-fecha'],
    'fecha inexistente' => ['2026-13-45'],
    'formato día-mes-año' => ['15/05/2026'],
]);

/*
|--------------------------------------------------------------------------
| ControladorPanel
|--------------------------------------------------------------------------
*/

it('acota metricas_pdp y metricas_reporte según rol entre docente, administrador y participante', function () use ($emitirCertificadoFirmado): void {
    $admin = Usuario::factory()->administrador()->create();
    $docenteA = Usuario::factory()->docente()->create();
    $docenteB = Usuario::factory()->docente()->create();
    $participante = Usuario::factory()->create();

    $cursoA = Curso::factory()->for($docenteA, 'docente')->actaCerrada($admin)->create([
        'codigo_pdp' => 'PDP-DOC-A',
        'presupuesto_asignado' => 10000,
        'presupuesto_ejecutado' => 8000,
        'horas' => 20,
        'total_sesiones' => 4,
    ]);
    $emitirCertificadoFirmado($cursoA, ['dni' => '70001111']);
    $reprobadoA = Inscripcion::factory()->for($cursoA, 'curso')->reprobado(8.0, 1)->create(['dni' => '70002222']);
    Inscripcion::factory()->for($cursoA, 'curso')->cancelado()->create(['dni' => '70003333']);
    RegistroAsistencia::factory()->for($cursoA, 'curso')->for($reprobadoA, 'inscripcion')->create([
        'numero_sesion' => 1,
        'estado' => EstadoAsistencia::Presente->value,
    ]);

    $cursoB = Curso::factory()->for($docenteB, 'docente')->enCurso()->create([
        'codigo_pdp' => 'PDP-DOC-B',
        'presupuesto_asignado' => 50000,
        'presupuesto_ejecutado' => 25000,
        'horas' => 60,
        'total_sesiones' => 4,
    ]);
    Inscripcion::factory()->for($cursoB, 'curso')->aprobado(18.0, 4)->count(3)->create();

    $this->actingAs($docenteA)
        ->get(route('panel'))
        ->assertOk()
        ->assertInertia(fn ($pagina) => $pagina
            ->where('metricas.cantidad_dictados', 1)
            ->where('metricas_pdp.pdp_total', 1)
            ->where('metricas_pdp.pdp_concluidos', 1)
            ->where('metricas_pdp.tasa_ejecucion_pdp', 100)
            ->where('metricas_pdp.presupuesto_asignado', 10000)
            ->where('metricas_pdp.presupuesto_ejecutado', 8000)
            ->where('metricas_pdp.horas_totales_formacion', 20)
            ->where('metricas_reporte.total_participantes', 2)
            ->where('metricas_reporte.cantidad_aprobados', 1)
            ->where('metricas_reporte.cantidad_reprobados', 1)
            ->where('metricas_reporte.tasa_aprobacion', 50)
            ->where('metricas_reporte.certificados_emitidos', 1)
            ->where('metricas_reporte.asistencias_contabilizadas', 1)
            ->where('metricas_reporte.cursos_por_estado.concluido', 1)
            ->where('metricas_reporte.cursos_por_estado.en_curso', 0),
        );

    $this->actingAs($admin)
        ->get(route('panel'))
        ->assertOk()
        ->assertInertia(fn ($pagina) => $pagina
            ->where('metricas.cantidad_dictados', 2)
            ->where('metricas_pdp.pdp_total', 2)
            ->where('metricas_pdp.pdp_concluidos', 1)
            ->where('metricas_pdp.tasa_ejecucion_pdp', 50)
            ->where('metricas_pdp.presupuesto_asignado', 60000)
            ->where('metricas_pdp.presupuesto_ejecutado', 33000)
            ->where('metricas_pdp.horas_totales_formacion', 80)
            ->where('metricas_reporte.total_participantes', 5)
            ->where('metricas_reporte.cantidad_aprobados', 4)
            ->where('metricas_reporte.cantidad_reprobados', 1)
            ->where('metricas_reporte.tasa_aprobacion', 80)
            ->where('metricas_reporte.certificados_emitidos', 1)
            ->where('metricas_reporte.cursos_por_estado.concluido', 1)
            ->where('metricas_reporte.cursos_por_estado.en_curso', 1),
        );

    $this->actingAs($participante)
        ->get(route('panel'))
        ->assertOk()
        ->assertInertia(fn ($pagina) => $pagina
            ->where('metricas.cantidad_dictados', 0)
            ->where('metricas_pdp', null)
            ->where('metricas_reporte', null),
        );
});

/*
|--------------------------------------------------------------------------
| SanearDatosAcademicosCommand
|--------------------------------------------------------------------------
*/

it('reconcilia sesiones_asistidas desde registros reales sin fabricar filas y concluye cursos con acta cerrada', function (): void {
    $cursoCerrado = Curso::factory()->enCurso()->create([
        'total_sesiones' => 4,
        'acta_cerrada_en' => now()->subDay(),
    ]);
    $cursoAbierto = Curso::factory()->enCurso()->create([
        'total_sesiones' => 4,
        'acta_cerrada_en' => null,
    ]);

    $inflado = Inscripcion::factory()->for($cursoCerrado, 'curso')->create([
        'sesiones_asistidas' => 4,
        'estado' => EstadoInscripcion::Inscrito->value,
    ]);
    RegistroAsistencia::factory()->for($cursoCerrado, 'curso')->for($inflado, 'inscripcion')->create([
        'numero_sesion' => 1,
        'estado' => EstadoAsistencia::Presente->value,
    ]);
    RegistroAsistencia::factory()->for($cursoCerrado, 'curso')->for($inflado, 'inscripcion')->tardanza()->create([
        'numero_sesion' => 2,
    ]);
    RegistroAsistencia::factory()->for($cursoCerrado, 'curso')->for($inflado, 'inscripcion')->falta()->create([
        'numero_sesion' => 3,
    ]);
    RegistroAsistencia::factory()->for($cursoCerrado, 'curso')->for($inflado, 'inscripcion')->parcial()->create([
        'numero_sesion' => 4,
    ]);
    RegistroAsistencia::factory()->for($cursoCerrado, 'curso')->for($inflado, 'inscripcion')->create([
        'numero_sesion' => 5,
        'estado' => EstadoAsistencia::Presente->value,
    ]);

    $subcontado = Inscripcion::factory()->for($cursoAbierto, 'curso')->create([
        'sesiones_asistidas' => 0,
        'estado' => EstadoInscripcion::EnCurso->value,
    ]);
    foreach ([1, 2, 3] as $sesion) {
        RegistroAsistencia::factory()->for($cursoAbierto, 'curso')->for($subcontado, 'inscripcion')->create([
            'numero_sesion' => $sesion,
            'estado' => EstadoAsistencia::Presente->value,
        ]);
    }

    $cancelado = Inscripcion::factory()->for($cursoCerrado, 'curso')->cancelado()->create([
        'sesiones_asistidas' => 3,
    ]);

    $totalRegistrosAntes = RegistroAsistencia::count();

    $this->artisan('academico:sanear')->assertSuccessful();

    expect($cursoCerrado->fresh()?->estado)->toBe(EstadoCurso::Concluido);
    expect($cursoAbierto->fresh()?->estado)->toBe(EstadoCurso::EnCurso);
    expect($inflado->fresh()?->sesiones_asistidas)->toBe(2);
    expect($subcontado->fresh()?->sesiones_asistidas)->toBe(3);
    expect($cancelado->fresh()?->sesiones_asistidas)->toBe(3);
    expect(RegistroAsistencia::count())->toBe($totalRegistrosAntes);
});

it('firma certificados HMAC-SHA-256 únicamente para inscripciones aprobadas de actas cerradas', function (): void {
    $cursoCerrado = Curso::factory()->actaCerrada()->create();
    $cursoAbierto = Curso::factory()->enCurso()->create(['acta_cerrada_en' => null]);

    $aprobadoCerrado = Inscripcion::factory()->for($cursoCerrado, 'curso')->aprobado(17.0, 4)->create([
        'codigo_certificado' => 'CERT-SANEAR-001',
        'hash_certificado' => null,
        'certificado_emitido_en' => null,
    ]);
    $sinCodigoCerrado = Inscripcion::factory()->for($cursoCerrado, 'curso')->aprobado(16.0, 4)->create([
        'codigo_certificado' => null,
        'hash_certificado' => null,
        'certificado_emitido_en' => null,
    ]);
    $aprobadoAbierto = Inscripcion::factory()->for($cursoAbierto, 'curso')->aprobado(18.0, 4)->create([
        'codigo_certificado' => 'CERT-SANEAR-002',
        'hash_certificado' => null,
        'certificado_emitido_en' => null,
    ]);

    $this->artisan('academico:sanear')->assertSuccessful();

    $aprobadoCerrado->refresh()->load('curso');
    expect($aprobadoCerrado->hash_certificado)->not->toBeNull();
    expect($aprobadoCerrado->certificado_emitido_en)->not->toBeNull();
    expect(ServicioCertificado::verificarFirma($aprobadoCerrado))->toBeTrue();

    expect($sinCodigoCerrado->fresh()?->hash_certificado)->toBeNull();
    expect($aprobadoAbierto->fresh()?->hash_certificado)->toBeNull();
    expect($aprobadoAbierto->fresh()?->certificado_emitido_en)->toBeNull();
});

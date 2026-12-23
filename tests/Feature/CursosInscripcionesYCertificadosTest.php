<?php

use App\Enums\EstadoCurso;
use App\Enums\EstadoInscripcion;
use App\Models\ConfiguracionCertificado;
use App\Models\Curso;
use App\Models\Inscripcion;
use App\Models\RegistroAsistencia;
use App\Models\Usuario;
use App\Notifications\NotificacionParticipanteCurso;
use App\Services\ServicioCertificado;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

/**
 * PNG válido de 1x1 píxel (funciona incluso sin extensión GD habilitada).
 */
function crearPngFake(string $nombre = 'logo.png'): UploadedFile
{
    $bytesPng = (string) base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',
        true,
    );

    return UploadedFile::fake()->createWithContent($nombre, $bytesPng);
}

/**
 * Payload base válido para crear o actualizar cursos en pruebas.
 *
 * @param  array<string, mixed>  $sobrescrituras
 * @return array<string, mixed>
 */
function payloadCursoBase(array $sobrescrituras = []): array
{
    return array_merge([
        'titulo' => 'Gestión Municipal Digital',
        'institucion' => 'Municipalidad Distrital de San Jerónimo',
        'descripcion' => 'Capacitación técnica para servidores públicos municipales.',
        'nombre_docente' => 'Ing. Carlos Mendoza Quispe',
        'modalidad' => 'presencial',
        'tipo_curso' => 'interno',
        'fecha_inicio' => '2026-07-01',
        'fecha_fin' => '2026-07-15',
        'horas' => 16,
        'total_sesiones' => 4,
        'porcentaje_asistencia_minima' => 75,
        'capacidad' => 30,
        'estado' => EstadoCurso::Abierto->value,
    ], $sobrescrituras);
}

/**
 * Payload base válido para guardar configuración visual de certificados.
 *
 * @param  array<string, mixed>  $sobrescrituras
 * @return array<string, mixed>
 */
function payloadConfiguracionCertificadoBase(array $sobrescrituras = []): array
{
    return array_merge([
        'etiqueta_documento' => 'DIPLOMA',
        'ciudad_emision' => 'Cusco',
        'color_primario' => '#1a6b8a',
        'color_acento' => '#c99c2e',
        'estilo_borde' => 'clasico',
        'mostrar_logo_institucion' => '1',
        'mostrar_marca_agua' => '1',
        'mostrar_sello_oro' => '1',
        'mostrar_dni_alumno' => '1',
        'mostrar_horas' => '1',
        'mostrar_fechas' => '1',
        'mostrar_nota' => '1',
        'mostrar_asistencia' => '1',
        'mostrar_modulos' => '1',
        'mostrar_qr' => '1',
        'mostrar_hash' => '1',
        'mostrar_firma_docente' => '1',
        'mostrar_firma_director' => '1',
        'mostrar_sellos' => '1',
    ], $sobrescrituras);
}

/**
 * Emite en BD una inscripción aprobada con firma HMAC-SHA-256 válida.
 *
 * @param  array<string, mixed>  $atributos
 */
function crearCertificadoEmitido(Curso $curso, array $atributos = []): Inscripcion
{
    $inscripcion = Inscripcion::factory()->for($curso, 'curso')->aprobado(17.5, 4)->create($atributos);
    $inscripcion->setRelation('curso', $curso);
    $inscripcion->codigo_certificado = ServicioCertificado::generarCodigoCertificado($inscripcion);
    $inscripcion->hash_certificado = ServicioCertificado::firmar($inscripcion);
    $inscripcion->certificado_emitido_en = now();
    $inscripcion->save();

    return $inscripcion->refresh();
}

it('genera automáticamente el código correlativo al crear una capacitación sin código', function (): void {
    $this->travelTo('2026-06-10 09:00:00');

    $docente = Usuario::factory()->docente()->create();
    $codigoEsperado = Curso::generarSiguienteCodigo('2026');

    $this->actingAs($docente)
        ->post(route('cursos.guardar'), payloadCursoBase([
            'codigo' => '',
            'docente_id' => $docente->id,
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('cursos.indice'));

    $this->assertDatabaseHas('cursos', [
        'codigo' => $codigoEsperado,
        'titulo' => 'Gestión Municipal Digital',
        'docente_id' => $docente->id,
    ]);
});

it('rechaza reglas inválidas al crear un curso (fechas, URL y docente participante)', function (
    Closure $construirPayload,
    string $campoError,
): void {
    $administrador = Usuario::factory()->administrador()->create();
    $participante = Usuario::factory()->create();

    $this->actingAs($administrador)
        ->post(route('cursos.guardar'), $construirPayload($participante))
        ->assertSessionHasErrors($campoError);

    expect(Curso::count())->toBe(0);
})->with([
    'fecha_fin anterior a fecha_inicio' => [
        fn (): array => payloadCursoBase([
            'fecha_inicio' => '2026-07-20',
            'fecha_fin' => '2026-07-10',
        ]),
        'fecha_fin',
    ],
    'enlace de reunión virtual con esquema inválido' => [
        fn (): array => payloadCursoBase([
            'modalidad' => 'virtual',
            'enlace_reunion_virtual' => 'javascript:alert(1)',
        ]),
        'enlace_reunion_virtual',
    ],
    'docente_id apuntando a un usuario con rol participante (M10)' => [
        fn (Usuario $participante): array => payloadCursoBase([
            'docente_id' => $participante->id,
        ]),
        'docente_id',
    ],
]);

it('rechaza crear un curso con cruce de horario para el mismo docente activo', function (): void {
    $docente = Usuario::factory()->docente()->create();

    Curso::factory()->for($docente, 'docente')->create([
        'codigo' => 'SIGC-2026-SOLAP',
        'modalidad' => 'presencial',
        'estado' => EstadoCurso::Abierto,
        'fecha_inicio' => '2026-07-01',
        'fecha_fin' => '2026-07-15',
        'horas' => 16,
        'total_sesiones' => 4,
    ]);

    $this->actingAs($docente)
        ->post(route('cursos.guardar'), payloadCursoBase([
            'docente_id' => $docente->id,
            'modalidad' => 'presencial',
            'fecha_inicio' => '2026-07-10',
            'fecha_fin' => '2026-07-20',
            'horas' => 16,
            'total_sesiones' => 4,
        ]))
        ->assertSessionHasErrors('docente_id');

    expect(Curso::where('docente_id', $docente->id)->count())->toBe(1);
});

it('bloquea la modificación de código, horas, sesiones, asistencia mínima y estado cuando el acta está cerrada (H4)', function (): void {
    $administrador = Usuario::factory()->administrador()->create();
    $docente = Usuario::factory()->docente()->create();
    $curso = Curso::factory()->for($docente, 'docente')->actaCerrada($administrador)->create([
        'codigo' => 'SIGC-2026-CERR',
        'horas' => 20,
        'total_sesiones' => 4,
        'porcentaje_asistencia_minima' => 75,
    ]);

    $this->actingAs($administrador)
        ->put(route('cursos.actualizar', $curso), payloadCursoBase([
            'codigo' => 'SIGC-2026-MODI',
            'docente_id' => $docente->id,
            'horas' => 40,
            'total_sesiones' => 8,
            'porcentaje_asistencia_minima' => 90,
            'estado' => EstadoCurso::Abierto->value,
        ]))
        ->assertSessionHasErrors([
            'codigo',
            'horas',
            'total_sesiones',
            'porcentaje_asistencia_minima',
            'estado',
        ]);

    $curso->refresh();
    expect($curso->codigo)->toBe('SIGC-2026-CERR');
    expect($curso->horas)->toBe(20);
    expect($curso->total_sesiones)->toBe(4);
    expect($curso->porcentaje_asistencia_minima)->toBe(75);
    expect($curso->estado)->toBe(EstadoCurso::Concluido);
});

it('impide eliminar cursos con acta cerrada o certificados emitidos y permite al administrador borrar un curso abierto sin certificados', function (): void {
    $administrador = Usuario::factory()->administrador()->create();
    $docente = Usuario::factory()->docente()->create();

    $cursoActaCerrada = Curso::factory()->for($docente, 'docente')->actaCerrada($administrador)->create();
    $cursoConCertificado = Curso::factory()->for($docente, 'docente')->create(['estado' => EstadoCurso::Abierto]);
    crearCertificadoEmitido($cursoConCertificado);
    $cursoEliminable = Curso::factory()->for($docente, 'docente')->create(['estado' => EstadoCurso::Abierto]);

    $this->actingAs($administrador)
        ->delete(route('cursos.eliminar', $cursoActaCerrada))
        ->assertSessionHasErrors('curso');

    $this->assertDatabaseHas('cursos', ['id' => $cursoActaCerrada->id]);

    $this->actingAs($administrador)
        ->delete(route('cursos.eliminar', $cursoConCertificado))
        ->assertSessionHasErrors('curso');

    $this->assertDatabaseHas('cursos', ['id' => $cursoConCertificado->id]);

    $this->actingAs($docente)
        ->delete(route('cursos.eliminar', $cursoEliminable))
        ->assertForbidden();

    $this->actingAs($administrador)
        ->delete(route('cursos.eliminar', $cursoEliminable))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('cursos.indice'));

    $this->assertDatabaseMissing('cursos', ['id' => $cursoEliminable->id]);
});

it('protege el padrón nominal y la configuración de certificado en el detalle del curso según la Ley 29733', function (): void {
    $docente = Usuario::factory()->docente()->create();
    $curso = Curso::factory()->for($docente, 'docente')->create(['estado' => EstadoCurso::Abierto]);

    $participanteInscrito = Usuario::factory()->create(['dni' => '70111222']);
    $otroParticipante = Usuario::factory()->create(['dni' => '70333444']);
    $participanteCancelado = Usuario::factory()->create(['dni' => '70555666']);
    $usuarioMismoDniSinVinculo = Usuario::factory()->create(['dni' => '70777888']);

    $inscripcionPropia = Inscripcion::factory()->for($curso, 'curso')->create([
        'usuario_id' => $participanteInscrito->id,
        'dni' => '70111222',
        'estado' => EstadoInscripcion::Inscrito->value,
    ]);
    Inscripcion::factory()->for($curso, 'curso')->cancelado()->create([
        'usuario_id' => $participanteCancelado->id,
        'dni' => '70555666',
    ]);
    Inscripcion::factory()->for($curso, 'curso')->create([
        'usuario_id' => null,
        'dni' => '70777888',
        'estado' => EstadoInscripcion::Inscrito->value,
    ]);

    // Invitado
    $this->get(route('cursos.mostrar', $curso))
        ->assertOk()
        ->assertInertia(fn ($pagina) => $pagina
            ->where('es_personal_autorizado', false)
            ->where('curso.inscripciones', [])
            ->where('mi_inscripcion', null)
            ->where('configuracion_certificado', null),
        );

    // Otro participante no inscrito
    $this->actingAs($otroParticipante)
        ->get(route('cursos.mostrar', $curso))
        ->assertOk()
        ->assertInertia(fn ($pagina) => $pagina
            ->where('es_personal_autorizado', false)
            ->where('curso.inscripciones', [])
            ->where('mi_inscripcion', null)
            ->where('configuracion_certificado', null),
        );

    // Usuario distinto con el mismo DNI no vinculado
    $this->actingAs($usuarioMismoDniSinVinculo)
        ->get(route('cursos.mostrar', $curso))
        ->assertOk()
        ->assertInertia(fn ($pagina) => $pagina
            ->where('curso.inscripciones', [])
            ->where('mi_inscripcion', null)
            ->where('configuracion_certificado', null),
        );

    // Participante con inscripción activa recibe solo su propia ficha
    $this->actingAs($participanteInscrito)
        ->get(route('cursos.mostrar', $curso))
        ->assertOk()
        ->assertInertia(fn ($pagina) => $pagina
            ->where('es_personal_autorizado', false)
            ->where('curso.inscripciones', [])
            ->where('configuracion_certificado', null)
            ->where('mi_inscripcion.id', $inscripcionPropia->id)
            ->where('mi_inscripcion.dni', '70111222'),
        );

    // Participante cuya inscripción fue cancelada no recibe mi_inscripcion
    $this->actingAs($participanteCancelado)
        ->get(route('cursos.mostrar', $curso))
        ->assertOk()
        ->assertInertia(fn ($pagina) => $pagina
            ->where('curso.inscripciones', [])
            ->where('mi_inscripcion', null)
            ->where('configuracion_certificado', null),
        );
});

it('rechaza inscripciones en curso cerrado, DNI duplicado, aforo completo y DNI distinto al del usuario autenticado', function (): void {
    Notification::fake();

    $docente = Usuario::factory()->docente()->create();
    $cursoCerrado = Curso::factory()->for($docente, 'docente')->concluido()->create(['capacidad' => 10]);
    $cursoAbierto = Curso::factory()->for($docente, 'docente')->create(['capacidad' => 1, 'estado' => EstadoCurso::Abierto]);

    // Curso cerrado
    $this->post(route('cursos.inscribir', $cursoCerrado), [
        'dni' => '70001111',
        'nombres' => 'Ana',
        'paterno' => 'Flores',
        'correo' => 'ana.flores@mdsj.gob.pe',
    ])->assertSessionHasErrors('dni');

    Inscripcion::factory()->for($cursoAbierto, 'curso')->create([
        'dni' => '70002222',
        'estado' => EstadoInscripcion::Inscrito->value,
    ]);

    // Aforo completo
    $this->post(route('cursos.inscribir', $cursoAbierto), [
        'dni' => '70003333',
        'nombres' => 'Luis',
        'paterno' => 'Quispe',
        'correo' => 'luis.quispe@mdsj.gob.pe',
    ])->assertSessionHasErrors('dni');

    // DNI duplicado (verificado incluso como personal para omitir bloqueo de aforo)
    $this->actingAs($docente)
        ->post(route('cursos.inscribir', $cursoAbierto), [
            'dni' => '70002222',
            'nombres' => 'Otra',
            'paterno' => 'Persona',
            'correo' => 'otra.persona@mdsj.gob.pe',
        ])->assertSessionHasErrors('dni');

    // DNI distinto al de la cuenta autenticada
    $cursoConVacantes = Curso::factory()->for($docente, 'docente')->create(['capacidad' => 5, 'estado' => EstadoCurso::Abierto]);
    $participante = Usuario::factory()->create(['dni' => '70004444']);

    $this->actingAs($participante)
        ->post(route('cursos.inscribir', $cursoConVacantes), [
            'dni' => '70005555',
            'nombres' => 'Pedro',
            'paterno' => 'Ccama',
            'correo' => $participante->email,
        ])->assertSessionHasErrors('dni');

    Notification::assertNothingSent();
});

it('libera la vacante cuando existe una inscripción cancelada previa', function (): void {
    Notification::fake();

    $curso = Curso::factory()->create([
        'capacidad' => 1,
        'estado' => EstadoCurso::Abierto,
    ]);
    Inscripcion::factory()->for($curso, 'curso')->cancelado()->create([
        'dni' => '70000001',
    ]);

    $this->post(route('cursos.inscribir', $curso), [
        'dni' => '70000002',
        'nombres' => 'Lucia',
        'paterno' => 'Huaman',
        'materno' => 'Rojas',
        'correo' => 'lucia.huaman@mdsj.gob.pe',
    ])->assertSessionHasNoErrors()->assertRedirect();

    $this->assertDatabaseHas('inscripciones', [
        'curso_id' => $curso->id,
        'dni' => '70000002',
        'estado' => EstadoInscripcion::Inscrito->value,
    ]);
});

it('envía correo de confirmación detallado con nombre real, DNI y código de credencial al inscribirse sin cuenta', function (): void {
    Notification::fake();

    $curso = Curso::factory()->create([
        'capacidad' => 10,
        'estado' => EstadoCurso::Abierto,
        'modalidad' => 'virtual',
        'enlace_reunion_virtual' => 'https://meet.google.com/abc-defg-hij',
    ]);

    $this->post(route('cursos.inscribir', $curso), [
        'dni' => '74056487',
        'nombres' => 'Jhonatan Luis',
        'paterno' => 'Huanaco',
        'materno' => 'Huaman',
        'correo' => '  NOE.FRANKLIN.2099@GMAIL.COM  ',
        'telefono' => '987654321',
        'unidad_organica' => 'OTI',
    ])->assertSessionHasNoErrors()->assertRedirect();

    $this->assertDatabaseHas('inscripciones', [
        'curso_id' => $curso->id,
        'dni' => '74056487',
        'correo' => 'noe.franklin.2099@gmail.com',
    ]);

    Notification::assertSentOnDemand(
        NotificacionParticipanteCurso::class,
        function (NotificacionParticipanteCurso $notificacion, array $canales, AnonymousNotifiable $notificable) use ($curso): bool {
            $correo = $notificacion->toMail($notificable);
            $destino = $notificable->routeNotificationFor('mail');

            return $destino === 'noe.franklin.2099@gmail.com'
                && in_array('mail', $canales, true)
                && str_contains((string) $correo->subject, '[SIGC-MDSJ]')
                && str_contains((string) $correo->greeting, 'JHONATAN LUIS HUANACO HUAMAN')
                && ($notificacion->detalles['DNI'] ?? '') === '74056487'
                && ($notificacion->detalles['Código de credencial'] ?? '') === "INS-{$curso->id}-74056487"
                && ($notificacion->detalles['Sala virtual'] ?? '') === 'https://meet.google.com/abc-defg-hij'
                && is_array($notificacion->invitacionAcceso)
                && str_contains($notificacion->invitacionAcceso['registro_url'], '/register')
                && str_contains($notificacion->invitacionAcceso['login_url'], '/login');
        },
    );
});

it('no incluye invitación a crear cuenta en el correo cuando la inscripción ya pertenece a un usuario autenticado', function (): void {
    Notification::fake();

    $curso = Curso::factory()->create([
        'capacidad' => 10,
        'estado' => EstadoCurso::Abierto,
    ]);
    $usuario = Usuario::factory()->create([
        'dni' => '71112233',
        'name' => 'Carla',
        'paterno' => 'Flores',
        'email' => 'carla.flores@mdsj.gob.pe',
    ]);

    $this->actingAs($usuario)
        ->post(route('cursos.inscribir', $curso), [
            'dni' => '71112233',
            'nombres' => 'Carla',
            'paterno' => 'Flores',
            'correo' => 'carla.flores@mdsj.gob.pe',
        ])->assertSessionHasNoErrors()->assertRedirect();

    Notification::assertSentTo(
        $usuario,
        NotificacionParticipanteCurso::class,
        fn (NotificacionParticipanteCurso $notificacion): bool => $notificacion->invitacionAcceso === null
            && str_contains($notificacion->tituloCurso, $curso->titulo),
    );
});

it('no duplica apellidos en nombre_completo cuando el usuario autenticado tiene paterno nulo (regresión H1)', function (): void {
    Notification::fake();

    $curso = Curso::factory()->create([
        'capacidad' => 10,
        'estado' => EstadoCurso::Abierto,
    ]);
    $usuario = Usuario::factory()->create([
        'dni' => '74445555',
        'name' => 'Juan Perez Condori',
        'paterno' => null,
        'materno' => null,
        'email' => 'juan.perez@mdsj.gob.pe',
    ]);

    $this->actingAs($usuario)
        ->post(route('cursos.inscribir', $curso), [
            'dni' => '74445555',
            'nombres' => 'Juan',
            'paterno' => 'Perez',
            'materno' => 'Condori',
            'correo' => 'juan.perez@mdsj.gob.pe',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $inscripcion = Inscripcion::query()
        ->where('curso_id', $curso->id)
        ->where('dni', '74445555')
        ->firstOrFail();

    expect($inscripcion->usuario_id)->toBe($usuario->id);
    expect($inscripcion->nombres)->toBe('JUAN');
    expect($inscripcion->paterno)->toBe('PEREZ');
    expect($inscripcion->materno)->toBe('CONDORI');
    expect($inscripcion->nombre_completo)->toBe('JUAN PEREZ CONDORI');
});

it('rechaza correo nulo con HTTP 422 al actualizar una inscripción sin provocar error 500', function (): void {
    $docente = Usuario::factory()->docente()->create();
    $curso = Curso::factory()->for($docente, 'docente')->create(['estado' => EstadoCurso::EnCurso]);
    $inscripcion = Inscripcion::factory()->for($curso, 'curso')->create([
        'correo' => 'original@mdsj.gob.pe',
        'estado' => EstadoInscripcion::EnCurso->value,
    ]);

    $this->actingAs($docente)
        ->putJson(route('inscripciones.actualizar', $inscripcion), [
            'estado' => EstadoInscripcion::EnCurso->value,
            'nota_final' => 15.0,
            'correo' => null,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('correo');

    expect($inscripcion->refresh()->correo)->toBe('original@mdsj.gob.pe');
});

it('emite un certificado individual con firma HMAC-SHA-256 válida y consultable públicamente (regresión C2)', function (): void {
    Notification::fake();
    $this->travelTo('2026-08-15 10:00:00');

    $administrador = Usuario::factory()->administrador()->create();
    $docente = Usuario::factory()->docente()->create();
    $curso = Curso::factory()->for($docente, 'docente')->actaCerrada($administrador)->create([
        'total_sesiones' => 4,
        'porcentaje_asistencia_minima' => 75,
    ]);
    $inscripcion = Inscripcion::factory()->for($curso, 'curso')->create([
        'estado' => EstadoInscripcion::Aprobado->value,
        'nota_final' => 16.5,
        'sesiones_asistidas' => 3,
    ]);

    foreach ([1, 2, 3] as $sesion) {
        RegistroAsistencia::factory()->create([
            'curso_id' => $curso->id,
            'inscripcion_id' => $inscripcion->id,
            'numero_sesion' => $sesion,
            'estado' => 'presente',
        ]);
    }

    $this->actingAs($docente)
        ->post(route('inscripciones.certificado', $inscripcion))
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $inscripcion->refresh();
    expect($inscripcion->codigo_certificado)->not->toBeNull();
    expect($inscripcion->hash_certificado)->toHaveLength(64);
    expect($inscripcion->certificado_emitido_en)->not->toBeNull();
    expect(ServicioCertificado::verificarFirma($inscripcion))->toBeTrue();

    $this->getJson(route('certificados.consultar', ['codigo' => $inscripcion->codigo_certificado]))
        ->assertOk()
        ->assertJsonPath('exito', true)
        ->assertJsonPath('registros.0.codigo_certificado', $inscripcion->codigo_certificado)
        ->assertJsonPath('registros.0.firma_valida', true);
});

it('no duplica notificaciones al ejecutar una segunda emisión en lote de certificados', function (): void {
    Notification::fake();

    $administrador = Usuario::factory()->administrador()->create();
    $docente = Usuario::factory()->docente()->create();
    $participanteUsuario = Usuario::factory()->create(['dni' => '72223333']);

    $curso = Curso::factory()->for($docente, 'docente')->actaCerrada($administrador)->create([
        'total_sesiones' => 4,
        'porcentaje_asistencia_minima' => 75,
    ]);
    $inscripcion = Inscripcion::factory()->for($curso, 'curso')->aprobado(18.0, 4)->create([
        'usuario_id' => $participanteUsuario->id,
        'dni' => '72223333',
    ]);

    foreach ([1, 2, 3, 4] as $sesion) {
        RegistroAsistencia::factory()->create([
            'curso_id' => $curso->id,
            'inscripcion_id' => $inscripcion->id,
            'numero_sesion' => $sesion,
            'estado' => 'presente',
        ]);
    }

    // Primera emisión en lote
    $this->actingAs($docente)
        ->post(route('cursos.certificados.emitir-lote', $curso))
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    Notification::assertSentTo($participanteUsuario, NotificacionParticipanteCurso::class);
    $codigoOriginal = $inscripcion->refresh()->codigo_certificado;
    expect($codigoOriginal)->not->toBeNull();

    // Segunda ejecución: no debe volver a notificar ni alterar el código
    Notification::fake();

    $this->actingAs($docente)
        ->post(route('cursos.certificados.emitir-lote', $curso))
        ->assertSessionHasNoErrors()
        ->assertRedirect()
        ->assertSessionHas('info');

    Notification::assertNothingSent();
    expect($inscripcion->refresh()->codigo_certificado)->toBe($codigoOriginal);
});

it('limpia código, hash y fecha del certificado al reabrir el acta y responde 404 en consulta pública', function (): void {
    $administrador = Usuario::factory()->administrador()->create();
    $docente = Usuario::factory()->docente()->create();
    $curso = Curso::factory()->for($docente, 'docente')->actaCerrada($administrador)->create();
    $inscripcion = crearCertificadoEmitido($curso);
    $codigoAnterior = (string) $inscripcion->codigo_certificado;

    $this->getJson(route('certificados.consultar', ['codigo' => $codigoAnterior]))
        ->assertOk();

    $this->actingAs($administrador)
        ->post(route('cursos.acta.reabrir', $curso))
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $inscripcion->refresh();
    expect($curso->refresh()->actaEstaCerrada())->toBeFalse();
    expect($inscripcion->codigo_certificado)->toBeNull();
    expect($inscripcion->hash_certificado)->toBeNull();
    expect($inscripcion->certificado_emitido_en)->toBeNull();
    expect($inscripcion->estado)->toBe(EstadoInscripcion::EnCurso->value);

    $this->getJson(route('certificados.consultar', ['codigo' => $codigoAnterior]))
        ->assertNotFound();
});

it('oculta notas y firma_qr, enmascara DNI, valida HMAC/sig y prioriza codigo en la consulta pública', function (): void {
    $this->travelTo('2026-09-20 12:00:00');

    $administrador = Usuario::factory()->administrador()->create();
    $curso = Curso::factory()->actaCerrada($administrador)->create();

    $certificadoA = crearCertificadoEmitido($curso, [
        'dni' => '70123456',
        'nota_final' => 18.0,
    ]);
    $certificadoB = crearCertificadoEmitido($curso, [
        'dni' => '79876543',
        'nota_final' => 15.0,
    ]);

    // Consulta anónima por código: oculta nota y firma_qr y enmascara DNI
    $this->getJson(route('certificados.consultar', ['codigo' => $certificadoA->codigo_certificado]))
        ->assertOk()
        ->assertJsonPath('exito', true)
        ->assertJsonPath('dni', '****3456')
        ->assertJsonPath('registros.0.dni', '****3456')
        ->assertJsonPath('registros.0.nota_final', null)
        ->assertJsonPath('registros.0.nota_numerica', null)
        ->assertJsonPath('registros.0.firma_qr', '')
        ->assertJsonPath('registros.0.firma_valida', true);

    // Prioriza codigo cuando se envían codigo y dni simultáneamente
    $this->getJson(route('certificados.consultar', [
        'codigo' => $certificadoA->codigo_certificado,
        'dni' => $certificadoB->dni,
    ]))
        ->assertOk()
        ->assertJsonPath('registros.0.codigo_certificado', $certificadoA->codigo_certificado);

    // Acepta firma QR válida
    $firmaQrValida = ServicioCertificado::generarFirmaQr($certificadoA);
    $this->getJson(route('certificados.consultar', [
        'codigo' => $certificadoA->codigo_certificado,
        'sig' => $firmaQrValida,
    ]))
        ->assertOk()
        ->assertJsonPath('firma_qr_valida', true);

    // Rechaza ?sig= alterado con 422
    $this->getJson(route('certificados.consultar', [
        'codigo' => $certificadoA->codigo_certificado,
        'sig' => str_repeat('f', 32),
    ]))
        ->assertUnprocessable()
        ->assertJsonPath('firma_qr_valida', false);

    // Rechaza HMAC alterado en base de datos con 422
    $certificadoB->update(['hash_certificado' => str_repeat('a', 64)]);

    $this->getJson(route('certificados.consultar', ['codigo' => $certificadoB->codigo_certificado]))
        ->assertUnprocessable()
        ->assertJsonPath('firma_valida', false);
});

it('retorna codigo_curso e issued_at en verificarIntegridad, 404 para código desconocido y 422 para hash alterado', function (): void {
    $this->travelTo('2026-09-25 14:30:00');

    $administrador = Usuario::factory()->administrador()->create();
    $curso = Curso::factory()->actaCerrada($administrador)->create([
        'codigo' => 'SIGC-2026-INT',
    ]);
    $certificado = crearCertificadoEmitido($curso);

    $this->postJson(route('certificados.verificar_integridad'), [
        'codigo_certificado' => $certificado->codigo_certificado,
        'hash_certificado' => $certificado->hash_certificado,
    ])
        ->assertOk()
        ->assertJsonPath('verificado', true)
        ->assertJsonPath('codigo_curso', 'SIGC-2026-INT')
        ->assertJsonPath('issued_at', '25/09/2026');

    $this->postJson(route('certificados.verificar_integridad'), [
        'codigo_certificado' => 'CERT-INEXISTENTE-9999',
        'hash_certificado' => str_repeat('a', 64),
    ])
        ->assertNotFound()
        ->assertJsonPath('verificado', false);

    $this->postJson(route('certificados.verificar_integridad'), [
        'codigo_certificado' => $certificado->codigo_certificado,
        'hash_certificado' => str_repeat('1', 64),
    ])
        ->assertUnprocessable()
        ->assertJsonPath('verificado', false)
        ->assertJsonPath('hash_coincide', false);
});

it('sube, reemplaza, limpia el logo, rechaza SVG y restablece la configuración de certificado del curso', function (): void {
    Storage::fake('public');

    $docente = Usuario::factory()->docente()->create();
    $curso = Curso::factory()->for($docente, 'docente')->create([
        'institucion' => 'Municipalidad Distrital de San Jerónimo',
        'nombre_docente' => 'Dra. Elena Quispe',
    ]);

    // 1. Subida inicial de logo PNG
    $this->actingAs($docente)
        ->post(route('cursos.configuracion-certificado.actualizar', $curso), payloadConfiguracionCertificadoBase([
            'etiqueta_documento' => 'DIPLOMA PERSONALIZADO',
            'ciudad_emision' => 'Lima',
            'nombre_firmante_docente' => 'Ponente Alternativo',
            'imagen_logo' => crearPngFake('logo-inicial.png'),
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $configuracion = ConfiguracionCertificado::query()->where('curso_id', $curso->id)->firstOrFail();
    $rutaLogoInicial = (string) $configuracion->ruta_logo;
    expect($rutaLogoInicial)->not->toBe('');
    Storage::disk('public')->assertExists($rutaLogoInicial);

    // 2. Reemplazo del logo: elimina el archivo anterior tras confirmar transacción
    $this->actingAs($docente)
        ->post(route('cursos.configuracion-certificado.actualizar', $curso), payloadConfiguracionCertificadoBase([
            'imagen_logo' => crearPngFake('logo-nuevo.png'),
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $rutaLogoNuevo = (string) $configuracion->refresh()->ruta_logo;
    expect($rutaLogoNuevo)->not->toBe($rutaLogoInicial);
    Storage::disk('public')->assertExists($rutaLogoNuevo);
    Storage::disk('public')->assertMissing($rutaLogoInicial);

    // 3. Limpiar imagen_logo elimina el archivo y deja la columna nula
    $this->actingAs($docente)
        ->post(route('cursos.configuracion-certificado.actualizar', $curso), payloadConfiguracionCertificadoBase([
            'limpiar_imagen_logo' => '1',
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect($configuracion->refresh()->ruta_logo)->toBeNull();
    Storage::disk('public')->assertMissing($rutaLogoNuevo);

    // 4. Rechaza carga de archivos SVG
    $svgFalso = UploadedFile::fake()->createWithContent(
        'logo-invalido.svg',
        '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"></svg>',
    );

    $this->actingAs($docente)
        ->post(route('cursos.configuracion-certificado.actualizar', $curso), payloadConfiguracionCertificadoBase([
            'imagen_logo' => $svgFalso,
        ]))
        ->assertSessionHasErrors('imagen_logo');

    // 5. Restablece textos, institución y ponente desde los datos del curso
    $this->actingAs($docente)
        ->post(route('cursos.configuracion-certificado.restablecer', $curso))
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $configuracion->refresh();
    expect($configuracion->etiqueta_documento)->toBe('CERTIFICADO');
    expect($configuracion->ciudad_emision)->toBe('Cusco');
    expect($configuracion->encabezado_institucion)->toBe('Municipalidad Distrital de San Jerónimo');
    expect($configuracion->nombre_firmante_docente)->toBe('Dra. Elena Quispe');
    expect($configuracion->fecha_emision_manual)->toBeNull();
});

it('asigna automáticamente docente_id al docente creador e impide reasignarlo en actualización', function (): void {
    $docente = Usuario::factory()->docente()->create();
    $otroDocente = Usuario::factory()->docente()->create();

    $this->actingAs($docente)
        ->post(route('cursos.guardar'), [
            'titulo' => 'Taller de Seguridad Digital Municipal',
            'categoria_pdp' => '',
            'modalidad' => '',
            'tipo_curso' => '',
            'presupuesto_asignado' => '',
            'presupuesto_ejecutado' => '',
            'institucion' => 'Municipalidad Distrital de San Jerónimo',
            'nombre_docente' => 'Ponente Externo Referencial',
            'fecha_inicio' => now()->addDays(5)->toDateString(),
            'fecha_fin' => now()->addDays(10)->toDateString(),
            'horas' => 16,
            'total_sesiones' => 4,
            'porcentaje_asistencia_minima' => 75,
            'capacidad' => 25,
            'estado' => 'abierto',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $curso = Curso::query()->where('titulo', 'Taller de Seguridad Digital Municipal')->firstOrFail();
    expect($curso->docente_id)->toBe($docente->id);

    $this->actingAs($docente)
        ->put(route('cursos.actualizar', $curso), [
            'codigo' => $curso->codigo,
            'titulo' => 'Taller Actualizado',
            'categoria_pdp' => 'Competencias Digitales',
            'modalidad' => 'presencial',
            'tipo_curso' => 'interno',
            'institucion' => 'Municipalidad Distrital de San Jerónimo',
            'docente_id' => $otroDocente->id,
            'nombre_docente' => $docente->nombre_completo,
            'fecha_inicio' => now()->addDays(5)->toDateString(),
            'fecha_fin' => now()->addDays(10)->toDateString(),
            'horas' => 16,
            'total_sesiones' => 4,
            'porcentaje_asistencia_minima' => 75,
            'capacidad' => 25,
            'estado' => 'abierto',
        ])
        ->assertSessionHasErrors('docente_id');

    expect($curso->refresh()->docente_id)->toBe($docente->id);
});

it('oculta email y rol del docente públicamente, respeta mostrar_dni_alumno en búsqueda por DNI y retorna hash_certificado verificado', function (): void {
    $docente = Usuario::factory()->docente()->create(['email' => 'privado.docente@mdsj.gob.pe']);
    $admin = Usuario::factory()->administrador()->create();
    $curso = Curso::factory()->for($docente, 'docente')->actaCerrada($admin)->create();
    ConfiguracionCertificado::query()->create([
        'curso_id' => $curso->id,
        'mostrar_dni_alumno' => false,
    ]);
    $certificado = crearCertificadoEmitido($curso, ['dni' => '76665555']);

    $this->get(route('cursos.indice'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $pagina) => $pagina
            ->missing('cursos.data.0.docente.email')
            ->missing('cursos.data.0.docente.rol')
        );

    $respuestaDni = $this->getJson(route('certificados.consultar', ['dni' => '76665555']))
        ->assertOk()
        ->assertJsonPath('registros.0.dni', '****5555');

    expect((string) $respuestaDni->json('registros.0.url_verificacion'))->not->toContain('?sig=');

    $this->get(route('cursos.indice', ['busqueda' => ['x'], 'estado' => ['abierto']]))->assertOk();
    $this->get(route('certificados.indice', ['dni' => ['1'], 'codigo' => ['a'], 'sig' => ['x']]))->assertOk();
    $this->getJson(route('certificados.consultar', ['dni' => ['1'], 'codigo' => ['a']]))->assertUnprocessable();

    $this->postJson(route('certificados.verificar_integridad'), [
        'codigo_certificado' => $certificado->codigo_certificado,
        'hash_certificado' => $certificado->hash_certificado,
    ])
        ->assertOk()
        ->assertJsonPath('verificado', true)
        ->assertJsonPath('hash_certificado', $certificado->hash_certificado);
});

it('recalcula sesiones_asistidas en el panel según registros_asistencia reales', function (): void {
    $participante = Usuario::factory()->create(['dni' => '74443322']);
    $curso = Curso::factory()->create(['total_sesiones' => 4]);
    Inscripcion::factory()->for($curso, 'curso')->create([
        'usuario_id' => $participante->id,
        'dni' => '74443322',
        'sesiones_asistidas' => 2,
    ]);

    $this->actingAs($participante)
        ->get(route('panel'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $pagina) => $pagina
            ->where('inscripciones_participante.0.sesiones_asistidas', 0)
        );
});

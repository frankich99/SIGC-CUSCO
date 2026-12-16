<?php

use App\Enums\EstadoCurso;
use App\Enums\EstadoInscripcion;
use App\Models\Curso;
use App\Models\Inscripcion;
use App\Models\Usuario;
use App\Notifications\NotificacionParticipanteCurso;
use App\Services\ServicioCertificado;
use Illuminate\Support\Facades\Notification;

it('ejecuta el flujo integral desde la inscripción pública hasta la emisión y verificación HMAC-SHA-256 del certificado', function (): void {
    Notification::fake();

    $docente = Usuario::factory()->docente()->create();
    $participanteUsuario = Usuario::factory()->create([
        'dni' => '71234567',
        'name' => 'CARLOS',
        'paterno' => 'QUISPE',
        'materno' => 'MAMANI',
        'email' => 'carlos.quispe@mdsj.gob.pe',
    ]);
    $curso = Curso::factory()->for($docente, 'docente')->create([
        'codigo' => 'SIGC-2026-101',
        'titulo' => 'Gestión Pública y Transformación Digital',
        'horas' => 40,
        'total_sesiones' => 4,
        'porcentaje_asistencia_minima' => 75,
        'capacidad' => 20,
        'estado' => EstadoCurso::Abierto,
    ]);

    // 1. Inscripción en capacitación abierta
    $this->actingAs($participanteUsuario)
        ->post(route('cursos.inscribir', $curso), [
            'dni' => '71234567',
            'nombres' => 'Carlos',
            'paterno' => 'Quispe',
            'materno' => 'Mamani',
            'correo' => 'carlos.quispe@mdsj.gob.pe',
            'telefono' => '984123456',
            'unidad_organica' => 'OTI',
            'cargo' => 'Analista de Sistemas',
            'regimen_laboral' => 'CAS',
        ])
        ->assertRedirect();

    $inscripcion = Inscripcion::query()
        ->where('curso_id', $curso->id)
        ->where('dni', '71234567')
        ->firstOrFail();

    expect($inscripcion->codigo_credencial)->toBe("INS-{$curso->id}-71234567");
    Notification::assertSentTo($participanteUsuario, NotificacionParticipanteCurso::class);

    // 2. Registro de asistencias por sesión (3 de 4 sesiones = 75 %)
    foreach ([1, 2, 3] as $numeroSesion) {
        $this->actingAs($docente)
            ->postJson(route('cursos.sesiones.asistencia', ['curso' => $curso, 'sesion' => $numeroSesion]), [
                'identificador' => '71234567',
                'estado' => 'presente',
                'metodo' => 'manual',
            ])
            ->assertOk()
            ->assertJsonPath('exito', true)
            ->assertJsonPath('participante.sesiones_asistidas', $numeroSesion);
    }

    // 3. Registro de calificación vigesimal aprobatoria
    $this->actingAs($docente)
        ->put(route('inscripciones.actualizar', $inscripcion), [
            'estado' => EstadoInscripcion::EnCurso->value,
            'nota_final' => 18.5,
            'correo' => $inscripcion->correo,
        ])
        ->assertRedirect();

    // 4. Cierre oficial e inmutable del acta académica
    $this->actingAs($docente)
        ->post(route('cursos.acta.cerrar', $curso))
        ->assertRedirect();

    $curso->refresh();
    $inscripcion->refresh();

    expect($curso->actaEstaCerrada())->toBeTrue();
    expect($curso->estado)->toBe(EstadoCurso::Concluido);
    expect($inscripcion->estado)->toBe(EstadoInscripcion::Aprobado->value);
    expect($inscripcion->sesiones_asistidas)->toBe(3);

    // Bloquea modificaciones posteriores con el acta cerrada
    $this->actingAs($docente)
        ->from(route('cursos.mostrar', $curso))
        ->put(route('inscripciones.actualizar', $inscripcion), [
            'estado' => EstadoInscripcion::EnCurso->value,
            'nota_final' => 12,
        ])
        ->assertSessionHasErrors('curso');

    // 5. Emisión en lote de certificados firmados con HMAC-SHA-256
    $this->actingAs($docente)
        ->post(route('cursos.certificados.emitir-lote', $curso))
        ->assertRedirect();

    $inscripcion->refresh();

    expect($inscripcion->codigo_certificado)->not->toBeNull();
    expect($inscripcion->hash_certificado)->toHaveLength(64);
    expect(ServicioCertificado::verificarFirma($inscripcion))->toBeTrue();

    // 6. Consulta pública por DNI y verificación criptográfica de integridad
    $this->getJson(route('certificados.consultar', ['dni' => '71234567']))
        ->assertOk()
        ->assertJsonPath('exito', true)
        ->assertJsonPath('registros.0.codigo_certificado', $inscripcion->codigo_certificado)
        ->assertJsonPath('registros.0.firma_valida', true);

    $this->postJson(route('certificados.verificar_integridad'), [
        'codigo_certificado' => $inscripcion->codigo_certificado,
        'hash_certificado' => $inscripcion->hash_certificado,
    ])
        ->assertOk()
        ->assertJsonPath('verificado', true)
        ->assertJsonPath('firma_valida', true);

    // Rechaza un hash alterado con código HTTP 422
    $this->postJson(route('certificados.verificar_integridad'), [
        'codigo_certificado' => $inscripcion->codigo_certificado,
        'hash_certificado' => str_repeat('0', 64),
    ])
        ->assertUnprocessable()
        ->assertJsonPath('verificado', false)
        ->assertJsonPath('hash_coincide', false);

    // 7. Personalización de plantilla de certificado con módulos en español y reapertura administrativa del acta
    $this->actingAs($docente)
        ->post(route('cursos.configuracion-certificado.actualizar', $curso), [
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
            'modulos_personalizados' => json_encode([
                [
                    'numero' => 'MÓDULO I',
                    'titulo' => 'Gobierno Digital Municipal',
                    'horas' => '20 hrs.',
                    'temas' => 'Interoperabilidad y firma digital.',
                ],
            ]),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $administrador = Usuario::factory()->administrador()->create();

    $this->actingAs($administrador)
        ->post(route('cursos.acta.reabrir', $curso))
        ->assertRedirect();

    expect($inscripcion->refresh()->estado)->toBe(EstadoInscripcion::EnCurso->value);

    $this->actingAs($administrador)
        ->put(route('inscripciones.actualizar', $inscripcion), [
            'estado' => EstadoInscripcion::EnCurso->value,
            'nota_final' => 19.5,
            'correo' => $inscripcion->correo,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect((float) $inscripcion->refresh()->nota_final)->toBe(19.5);
});

it('impide inscripciones sobre el límite de vacantes y prohíbe a participantes cerrar actas', function (): void {
    Notification::fake();

    $docente = Usuario::factory()->docente()->create();
    $participante = Usuario::factory()->create(['dni' => '76543210']);
    $curso = Curso::factory()->for($docente, 'docente')->create([
        'capacidad' => 1,
        'estado' => EstadoCurso::Abierto,
    ]);

    Inscripcion::factory()->for($curso, 'curso')->create([
        'dni' => '70000001',
        'estado' => EstadoInscripcion::Inscrito->value,
    ]);

    // Aforo completo (capacidad = 1): rechaza segunda inscripción pública
    $this->post(route('cursos.inscribir', $curso), [
        'dni' => '70000002',
        'nombres' => 'Lucia',
        'paterno' => 'Huaman',
        'materno' => 'Rojas',
        'correo' => 'lucia.huaman@mdsj.gob.pe',
    ])->assertSessionHasErrors('dni');

    expect(Inscripcion::where('curso_id', $curso->id)->count())->toBe(1);

    // Participante sin privilegios recibe 403 al intentar cerrar el acta del curso
    $this->actingAs($participante)
        ->post(route('cursos.acta.cerrar', $curso))
        ->assertForbidden();

    Notification::assertNothingSent();
});

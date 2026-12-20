<?php

use App\Enums\EstadoCurso;
use App\Enums\EstadoInscripcion;
use App\Enums\RolUsuario;
use App\Models\AvisoCurso;
use App\Models\Curso;
use App\Models\Inscripcion;
use App\Models\MaterialCurso;
use App\Models\RegistroAsistencia;
use App\Models\Usuario;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia;

/**
 * Construye un escenario base reutilizable con los cinco actores RBAC y dos cursos aislados.
 *
 * @return array{
 *     admin: Usuario,
 *     docenteA: Usuario,
 *     docenteB: Usuario,
 *     participante: Usuario,
 *     otroParticipante: Usuario,
 *     cursoA: Curso,
 *     cursoB: Curso,
 *     inscripcionA: Inscripcion,
 *     inscripcionB: Inscripcion,
 * }
 */
function prepararEscenarioRbac(): array
{
    $admin = Usuario::factory()->administrador()->create();
    $docenteA = Usuario::factory()->docente()->create();
    $docenteB = Usuario::factory()->docente()->create();
    $participante = Usuario::factory()->create(['dni' => '71000001']);
    $otroParticipante = Usuario::factory()->create(['dni' => '71000002']);

    $cursoA = Curso::factory()->for($docenteA, 'docente')->create([
        'codigo' => 'SIGC-RBAC-A01',
        'titulo' => 'Curso Exclusivo Docente A',
        'fecha_inicio' => '2026-08-03',
        'fecha_fin' => '2026-08-14',
        'horas' => 24,
        'total_sesiones' => 4,
        'estado' => EstadoCurso::Abierto,
    ]);

    $cursoB = Curso::factory()->for($docenteB, 'docente')->create([
        'codigo' => 'SIGC-RBAC-B01',
        'titulo' => 'Curso Exclusivo Docente B',
        'fecha_inicio' => '2026-09-07',
        'fecha_fin' => '2026-09-18',
        'horas' => 24,
        'total_sesiones' => 4,
        'estado' => EstadoCurso::Abierto,
    ]);

    $inscripcionA = Inscripcion::factory()->for($cursoA, 'curso')->create([
        'usuario_id' => $participante->id,
        'dni' => $participante->dni,
        'correo' => $participante->email,
        'estado' => EstadoInscripcion::Inscrito->value,
    ]);

    $inscripcionB = Inscripcion::factory()->for($cursoB, 'curso')->create([
        'usuario_id' => $otroParticipante->id,
        'dni' => $otroParticipante->dni,
        'correo' => $otroParticipante->email,
        'estado' => EstadoInscripcion::Inscrito->value,
    ]);

    return compact(
        'admin',
        'docenteA',
        'docenteB',
        'participante',
        'otroParticipante',
        'cursoA',
        'cursoB',
        'inscripcionA',
        'inscripcionB',
    );
}

/**
 * Payload válido para creación o actualización de cursos en pruebas positivas.
 *
 * @return array<string, mixed>
 */
function payloadCursoValido(
    Usuario $docente,
    string $codigo = 'SIGC-2026-901',
    string $titulo = 'Gestión de Calidad en Servicios Públicos',
    string $fechaInicio = '2026-11-02',
    string $fechaFin = '2026-11-13',
): array {
    return [
        'codigo' => $codigo,
        'titulo' => $titulo,
        'institucion' => 'Municipalidad Distrital de San Jerónimo',
        'descripcion' => 'Capacitación institucional orientada al fortalecimiento técnico.',
        'docente_id' => $docente->id,
        'nombre_docente' => $docente->nombre_completo,
        'modalidad' => 'presencial',
        'tipo_curso' => 'interno',
        'fecha_inicio' => $fechaInicio,
        'fecha_fin' => $fechaFin,
        'horas' => 20,
        'total_sesiones' => 4,
        'porcentaje_asistencia_minima' => 75,
        'capacidad' => 30,
        'estado' => EstadoCurso::Abierto->value,
    ];
}

it('evalúa correctamente la matriz de permisos de PoliticaCurso para cada rol', function (string $actorClave, array $esperado): void {
    $escenario = prepararEscenarioRbac();
    /** @var Usuario|null $actor */
    $actor = $actorClave === 'guest' ? null : $escenario[$actorClave];
    $cursoA = $escenario['cursoA'];

    $gate = Gate::forUser($actor);

    expect($gate->allows('verCualquiera', Curso::class))->toBe($esperado['verCualquiera']);
    expect($gate->allows('ver', $cursoA))->toBe($esperado['ver']);
    expect($gate->allows('crear', Curso::class))->toBe($esperado['crear']);
    expect($gate->allows('actualizar', $cursoA))->toBe($esperado['actualizar']);
    expect($gate->allows('gestionarAsistencia', $cursoA))->toBe($esperado['gestionarAsistencia']);
    expect($gate->allows('gestionarAcademico', $cursoA))->toBe($esperado['gestionarAcademico']);
    expect($gate->allows('reabrirActa', $cursoA))->toBe($esperado['reabrirActa']);
    expect($gate->allows('eliminar', $cursoA))->toBe($esperado['eliminar']);
})->with([
    'invitado (sin sesión)' => ['guest', [
        'verCualquiera' => true,
        'ver' => true,
        'crear' => false,
        'actualizar' => false,
        'gestionarAsistencia' => false,
        'gestionarAcademico' => false,
        'reabrirActa' => false,
        'eliminar' => false,
    ]],
    'participante' => ['participante', [
        'verCualquiera' => true,
        'ver' => true,
        'crear' => false,
        'actualizar' => false,
        'gestionarAsistencia' => false,
        'gestionarAcademico' => false,
        'reabrirActa' => false,
        'eliminar' => false,
    ]],
    'docente A (propietario)' => ['docenteA', [
        'verCualquiera' => true,
        'ver' => true,
        'crear' => true,
        'actualizar' => true,
        'gestionarAsistencia' => true,
        'gestionarAcademico' => true,
        'reabrirActa' => false,
        'eliminar' => false,
    ]],
    'docente B (otro curso)' => ['docenteB', [
        'verCualquiera' => true,
        'ver' => true,
        'crear' => true,
        'actualizar' => false,
        'gestionarAsistencia' => false,
        'gestionarAcademico' => false,
        'reabrirActa' => false,
        'eliminar' => false,
    ]],
    'administrador' => ['admin', [
        'verCualquiera' => true,
        'ver' => true,
        'crear' => true,
        'actualizar' => true,
        'gestionarAsistencia' => true,
        'gestionarAcademico' => true,
        'reabrirActa' => true,
        'eliminar' => true,
    ]],
]);

it('evalúa correctamente la matriz de permisos de PoliticaInscripcion incluyendo aislamiento entre participantes', function (string $actorClave, bool $gestionar, bool $verCredencial, bool $eliminar): void {
    $escenario = prepararEscenarioRbac();
    /** @var Usuario|null $actor */
    $actor = $actorClave === 'guest' ? null : $escenario[$actorClave];
    $inscripcionA = $escenario['inscripcionA'];

    $gate = Gate::forUser($actor);

    expect($gate->allows('gestionar', $inscripcionA))->toBe($gestionar);
    expect($gate->allows('verCredencial', $inscripcionA))->toBe($verCredencial);
    expect($gate->allows('eliminar', $inscripcionA))->toBe($eliminar);
})->with([
    'invitado (sin sesión)' => ['guest', false, false, false],
    'participante dueño de la inscripción' => ['participante', false, true, false],
    'otro participante ajeno' => ['otroParticipante', false, false, false],
    'docente A (propietario del curso)' => ['docenteA', true, true, true],
    'docente B (otro curso)' => ['docenteB', false, false, false],
    'administrador' => ['admin', true, true, true],
]);

it('deniega verCredencial en PoliticaInscripcion cuando la inscripción tiene el mismo DNI pero usuario_id nulo', function (): void {
    $docente = Usuario::factory()->docente()->create();
    $participante = Usuario::factory()->create(['dni' => '72998877']);
    $curso = Curso::factory()->for($docente, 'docente')->create();
    $inscripcionSinVincular = Inscripcion::factory()->for($curso, 'curso')->create([
        'usuario_id' => null,
        'dni' => '72998877',
        'correo' => 'otra.persona@ejemplo.com',
    ]);

    expect(Gate::forUser($participante)->allows('verCredencial', $inscripcionSinVincular))->toBeFalse();

    $this->actingAs($participante)
        ->getJson(route('inscripciones.qr-credencial', $inscripcionSinVincular))
        ->assertForbidden();
});

it('evalúa correctamente la matriz de permisos de PoliticaUsuario solo para administradores', function (string $actorClave, bool $esperado): void {
    $escenario = prepararEscenarioRbac();
    /** @var Usuario|null $actor */
    $actor = $actorClave === 'guest' ? null : $escenario[$actorClave];
    $objetivo = $escenario['participante'];

    $gate = Gate::forUser($actor);

    expect($gate->allows('verListado', Usuario::class))->toBe($esperado);
    expect($gate->allows('actualizarRol', $objetivo))->toBe($esperado);
})->with([
    'invitado (sin sesión)' => ['guest', false],
    'participante' => ['participante', false],
    'docente A' => ['docenteA', false],
    'docente B' => ['docenteB', false],
    'administrador' => ['admin', true],
]);

it('redirige al login a visitantes no autenticados en todas las rutas protegidas de la matriz RBAC', function (): void {
    $escenario = prepararEscenarioRbac();
    $cursoA = $escenario['cursoA'];
    $inscripcionA = $escenario['inscripcionA'];
    $objetivo = $escenario['participante'];

    $this->get(route('cursos.crear'))->assertRedirect(route('login'));
    $this->post(route('cursos.guardar'), [])->assertRedirect(route('login'));
    $this->get(route('cursos.editar', $cursoA))->assertRedirect(route('login'));
    $this->put(route('cursos.actualizar', $cursoA), [])->assertRedirect(route('login'));
    $this->delete(route('cursos.eliminar', $cursoA))->assertRedirect(route('login'));
    $this->post(route('cursos.acta.cerrar', $cursoA))->assertRedirect(route('login'));
    $this->post(route('cursos.acta.reabrir', $cursoA))->assertRedirect(route('login'));
    $this->post(route('cursos.certificados.emitir-lote', $cursoA))->assertRedirect(route('login'));
    $this->get(route('cursos.reportes.asistencia-csv', $cursoA))->assertRedirect(route('login'));
    $this->get(route('cursos.reportes.acta-csv', $cursoA))->assertRedirect(route('login'));
    $this->get(route('cursos.reportes.acta', $cursoA))->assertRedirect(route('login'));
    $this->get(route('usuarios.indice'))->assertRedirect(route('login'));
    $this->put(route('usuarios.actualizar-rol', $objetivo), ['rol' => RolUsuario::Docente->value])->assertRedirect(route('login'));
    $this->get(route('inscripciones.qr-credencial', $inscripcionA))->assertRedirect(route('login'));
});

it('retorna 403 al rol participante en todos los endpoints de gestión académica, cursos y usuarios', function (): void {
    $escenario = prepararEscenarioRbac();
    $participante = $escenario['participante'];
    $cursoA = $escenario['cursoA'];
    $inscripcionB = $escenario['inscripcionB'];
    $objetivo = $escenario['otroParticipante'];

    $this->actingAs($participante)->get(route('cursos.crear'))->assertForbidden();
    $this->actingAs($participante)->post(route('cursos.guardar'), payloadCursoValido($escenario['docenteA']))->assertForbidden();
    $this->actingAs($participante)->get(route('cursos.editar', $cursoA))->assertForbidden();
    $this->actingAs($participante)->put(route('cursos.actualizar', $cursoA), payloadCursoValido($escenario['docenteA'], $cursoA->codigo))->assertForbidden();
    $this->actingAs($participante)->delete(route('cursos.eliminar', $cursoA))->assertForbidden();
    $this->actingAs($participante)->post(route('cursos.acta.cerrar', $cursoA))->assertForbidden();
    $this->actingAs($participante)->post(route('cursos.acta.reabrir', $cursoA))->assertForbidden();
    $this->actingAs($participante)->post(route('cursos.certificados.emitir-lote', $cursoA))->assertForbidden();
    $this->actingAs($participante)->get(route('cursos.reportes.asistencia-csv', $cursoA))->assertForbidden();
    $this->actingAs($participante)->get(route('cursos.reportes.acta-csv', $cursoA))->assertForbidden();
    $this->actingAs($participante)->get(route('cursos.reportes.acta', $cursoA))->assertForbidden();
    $this->actingAs($participante)->get(route('usuarios.indice'))->assertForbidden();
    $this->actingAs($participante)->put(route('usuarios.actualizar-rol', $objetivo), ['rol' => RolUsuario::Admin->value])->assertForbidden();
    $this->actingAs($participante)->get(route('inscripciones.qr-credencial', $inscripcionB))->assertForbidden();
});

it('retorna 403 al docente ajeno (Docente B) sobre recursos del curso A y administración de usuarios', function (): void {
    $escenario = prepararEscenarioRbac();
    $docenteB = $escenario['docenteB'];
    $cursoA = $escenario['cursoA'];
    $inscripcionA = $escenario['inscripcionA'];
    $objetivo = $escenario['participante'];

    $this->actingAs($docenteB)->get(route('cursos.editar', $cursoA))->assertForbidden();
    $this->actingAs($docenteB)->put(route('cursos.actualizar', $cursoA), payloadCursoValido($docenteB, $cursoA->codigo))->assertForbidden();
    $this->actingAs($docenteB)->delete(route('cursos.eliminar', $cursoA))->assertForbidden();
    $this->actingAs($docenteB)->post(route('cursos.acta.cerrar', $cursoA))->assertForbidden();
    $this->actingAs($docenteB)->post(route('cursos.acta.reabrir', $cursoA))->assertForbidden();
    $this->actingAs($docenteB)->post(route('cursos.certificados.emitir-lote', $cursoA))->assertForbidden();
    $this->actingAs($docenteB)->get(route('cursos.reportes.asistencia-csv', $cursoA))->assertForbidden();
    $this->actingAs($docenteB)->get(route('cursos.reportes.acta-csv', $cursoA))->assertForbidden();
    $this->actingAs($docenteB)->get(route('cursos.reportes.acta', $cursoA))->assertForbidden();
    $this->actingAs($docenteB)->get(route('inscripciones.qr-credencial', $inscripcionA))->assertForbidden();
    $this->actingAs($docenteB)->get(route('usuarios.indice'))->assertForbidden();
    $this->actingAs($docenteB)->put(route('usuarios.actualizar-rol', $objetivo), ['rol' => RolUsuario::Docente->value])->assertForbidden();
});

it('retorna 403 al docente propietario (Docente A) en acciones exclusivas de administrador', function (): void {
    $escenario = prepararEscenarioRbac();
    $docenteA = $escenario['docenteA'];
    $cursoA = $escenario['cursoA'];
    $objetivo = $escenario['participante'];

    $this->actingAs($docenteA)->delete(route('cursos.eliminar', $cursoA))->assertForbidden();
    $this->actingAs($docenteA)->post(route('cursos.acta.reabrir', $cursoA))->assertForbidden();
    $this->actingAs($docenteA)->get(route('usuarios.indice'))->assertForbidden();
    $this->actingAs($docenteA)->put(route('usuarios.actualizar-rol', $objetivo), ['rol' => RolUsuario::Docente->value])->assertForbidden();

    $this->assertDatabaseHas('cursos', ['id' => $cursoA->id]);
    expect($objetivo->refresh()->rol)->toBe(RolUsuario::Participante);
});

it('permite a docente propietario crear, editar y consultar reportes de su propio curso y credencial QR', function (): void {
    $escenario = prepararEscenarioRbac();
    $docenteA = $escenario['docenteA'];
    $cursoA = $escenario['cursoA'];
    $inscripcionA = $escenario['inscripcionA'];
    $participante = $escenario['participante'];

    $this->actingAs($docenteA)->get(route('cursos.crear'))->assertOk();
    $this->actingAs($docenteA)
        ->post(route('cursos.guardar'), payloadCursoValido($docenteA, 'SIGC-2026-905', 'Auditoría Gubernamental'))
        ->assertRedirect(route('cursos.indice'));
    $this->assertDatabaseHas('cursos', ['codigo' => 'SIGC-2026-905', 'docente_id' => $docenteA->id]);

    $this->actingAs($docenteA)->get(route('cursos.editar', $cursoA))->assertOk();
    $this->actingAs($docenteA)
        ->put(route('cursos.actualizar', $cursoA), payloadCursoValido($docenteA, $cursoA->codigo, 'Curso A Actualizado', '2026-12-01', '2026-12-12'))
        ->assertRedirect(route('cursos.mostrar', $cursoA));
    $this->assertDatabaseHas('cursos', ['id' => $cursoA->id, 'titulo' => 'Curso A Actualizado']);

    $this->actingAs($docenteA)->get(route('cursos.reportes.asistencia-csv', $cursoA))->assertOk();
    $this->actingAs($docenteA)->get(route('cursos.reportes.acta-csv', $cursoA))->assertOk();
    $this->actingAs($docenteA)
        ->get(route('cursos.reportes.acta', $cursoA))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $pagina) => $pagina->component('cursos/reportes/ActaOficial'));

    $this->actingAs($docenteA)
        ->getJson(route('inscripciones.qr-credencial', $inscripcionA))
        ->assertOk()
        ->assertJsonStructure(['codigo', 'svg']);

    $this->actingAs($participante)
        ->getJson(route('inscripciones.qr-credencial', $inscripcionA))
        ->assertOk()
        ->assertJsonPath('codigo', $inscripcionA->codigo_credencial);
});

it('permite al administrador reabrir actas, eliminar cursos sin certificados y gestionar roles de usuarios', function (): void {
    $escenario = prepararEscenarioRbac();
    $admin = $escenario['admin'];
    $cursoCerrado = Curso::factory()->actaCerrada($admin)->create([
        'docente_id' => $escenario['docenteA']->id,
    ]);
    $cursoEliminable = $escenario['cursoB'];
    $objetivo = $escenario['participante'];

    $this->actingAs($admin)
        ->post(route('cursos.acta.reabrir', $cursoCerrado))
        ->assertRedirect();

    $cursoCerrado->refresh();
    expect($cursoCerrado->actaEstaCerrada())->toBeFalse();
    expect($cursoCerrado->estado)->toBe(EstadoCurso::EnCurso);

    $this->actingAs($admin)
        ->delete(route('cursos.eliminar', $cursoEliminable))
        ->assertRedirect(route('cursos.indice'));
    $this->assertDatabaseMissing('cursos', ['id' => $cursoEliminable->id]);

    $this->actingAs($admin)
        ->get(route('usuarios.indice'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $pagina) => $pagina->component('usuarios/Indice'));

    $this->actingAs($admin)
        ->put(route('usuarios.actualizar-rol', $objetivo), ['rol' => RolUsuario::Docente->value])
        ->assertRedirect();
    expect($objetivo->refresh()->rol)->toBe(RolUsuario::Docente);

    $this->actingAs($admin)
        ->put(route('usuarios.actualizar-rol', $admin), ['rol' => RolUsuario::Participante->value])
        ->assertRedirect()
        ->assertSessionHas('error');
    expect($admin->refresh()->rol)->toBe(RolUsuario::Admin);
});

it('aísla recursos cruzados entre cursos con 404 en certificados, materiales y avisos', function (): void {
    $escenario = prepararEscenarioRbac();
    $docenteA = $escenario['docenteA'];
    $docenteB = $escenario['docenteB'];
    $cursoA = $escenario['cursoA'];
    $cursoB = $escenario['cursoB'];
    $inscripcionB = $escenario['inscripcionB'];

    $materialB = MaterialCurso::factory()->for($cursoB, 'curso')->create();
    $avisoB = AvisoCurso::factory()->for($cursoB, 'curso')->create([
        'enviado_por' => $docenteB->id,
    ]);

    $this->actingAs($docenteA)
        ->getJson(route('cursos.certificados.datos', ['curso' => $cursoA, 'inscripcion' => $inscripcionB]))
        ->assertNotFound();

    $this->actingAs($docenteB)
        ->getJson(route('cursos.certificados.datos', ['curso' => $cursoB, 'inscripcion' => $inscripcionB]))
        ->assertOk()
        ->assertJsonPath('exito', true);

    $this->actingAs($docenteA)
        ->delete(route('cursos.materiales.eliminar', ['curso' => $cursoA, 'material' => $materialB]))
        ->assertNotFound();
    $this->assertDatabaseHas('materiales_curso', ['id' => $materialB->id]);

    $this->actingAs($docenteA)
        ->delete(route('cursos.notificaciones.eliminar', ['curso' => $cursoA, 'aviso' => $avisoB]))
        ->assertNotFound();
    $this->assertDatabaseHas('avisos_curso', ['id' => $avisoB->id]);
});

it('rechaza justificar una inscripción perteneciente a otro curso y protege el registro de asistencia ajeno', function (): void {
    $escenario = prepararEscenarioRbac();
    $docenteA = $escenario['docenteA'];
    $docenteB = $escenario['docenteB'];
    $cursoA = $escenario['cursoA'];
    $cursoB = $escenario['cursoB'];
    $inscripcionB = $escenario['inscripcionB'];

    $registroB = RegistroAsistencia::create([
        'curso_id' => $cursoB->id,
        'inscripcion_id' => $inscripcionB->id,
        'numero_sesion' => 1,
        'estado' => 'sin_salida',
        'metodo' => 'dni_lector',
        'registrado_en' => now(),
        'registrado_por' => $docenteB->id,
    ]);

    // Comportamiento actual: ControladorKioscoAsistencia::justificar delega a
    // ServicioPermanenciaAsistencia::justificar(), que lanza ValidationException (HTTP 422)
    // en lugar de abort(404) / scopeBindings() cuando la inscripción pertenece a otro curso.
    $this->actingAs($docenteA)
        ->postJson(
            route('cursos.sesiones.justificar', ['curso' => $cursoA, 'sesion' => 1, 'inscripcion' => $inscripcionB]),
            ['motivo' => 'Justificación presentada en mesa de partes'],
        )
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['inscripcion'])
        ->assertJsonPath('errors.inscripcion.0', 'La inscripción no pertenece a esta capacitación.');

    $registroB->refresh();
    expect($registroB->estado)->toBe('sin_salida');
    expect($registroB->justificacion)->toBeNull();
});

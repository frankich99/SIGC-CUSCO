<?php

use App\Enums\EstadoAsistencia;
use App\Enums\EstadoCurso;
use App\Enums\RolUsuario;
use App\Enums\UnidadMunicipal;
use App\Models\AvisoCurso;
use App\Models\Curso;
use App\Models\Inscripcion;
use App\Models\MaterialCurso;
use App\Models\RegistroAsistencia;
use App\Models\SolicitudRol;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;

/**
 * Construye un escenario integral multi-rol con finanzas, embudo, asistencia, distribuciones y solicitudes de rol.
 *
 * @return array{
 *     superAdmin: Usuario,
 *     adminRegular: Usuario,
 *     docenteA: Usuario,
 *     docenteB: Usuario,
 *     participante: Usuario,
 *     participanteSinVerificar: Usuario,
 *     cursoA: Curso,
 *     cursoB: Curso,
 *     solicitudPendiente: SolicitudRol
 * }
 */
function prepararEscenarioEjecutivoPanel(): array
{
    $superAdmin = Usuario::factory()->create([
        'name' => 'Franki',
        'paterno' => 'Choquenaira',
        'materno' => 'Quispe',
        'dni' => '70000001',
        'rol' => RolUsuario::SuperAdmin,
        'two_factor_confirmed_at' => now(),
    ]);

    $adminRegular = Usuario::factory()->administrador()->create([
        'name' => 'Elena',
        'paterno' => 'Rojas',
        'dni' => '70000002',
    ]);

    $docenteA = Usuario::factory()->docente()->create([
        'name' => 'Aldo',
        'paterno' => 'Yaranga',
        'dni' => '70000003',
    ]);

    // Docente A con Passkey registrada y 2FA confirmado para validar que no se duplique el conteo de seguridad.
    $docenteA->forceFill(['two_factor_confirmed_at' => now()])->save();
    DB::table('passkeys')->insert([
        'user_id' => $docenteA->id,
        'name' => 'YubiKey Institucional',
        'credential_id' => 'cred-docente-a-001',
        'credential' => json_encode(['id' => 'cred-docente-a-001']),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $docenteB = Usuario::factory()->docente()->create([
        'name' => 'Carolay',
        'paterno' => 'Ccama',
        'dni' => '70000004',
    ]);
    DB::table('passkeys')->insert([
        'user_id' => $docenteB->id,
        'name' => 'Windows Hello',
        'credential_id' => 'cred-docente-b-001',
        'credential' => json_encode(['id' => 'cred-docente-b-001']),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $participante = Usuario::factory()->create([
        'name' => 'Rosa',
        'paterno' => 'Huamán',
        'materno' => 'Quispe',
        'dni' => '74112233',
        'email' => 'rosa.huaman@mdsj.gob.pe',
        'unidad_organica' => UnidadMunicipal::OTI->value,
        'rol' => RolUsuario::Participante,
    ]);

    $participanteSinVerificar = Usuario::factory()->sinVerificar()->create([
        'dni' => '74998877',
        'rol' => RolUsuario::Participante,
    ]);

    $cursoA = Curso::factory()->for($docenteA, 'docente')->actaCerrada($superAdmin)->create([
        'codigo' => 'SIGC-EXEC-001',
        'codigo_pdp' => 'PDP-2026-101',
        'categoria_pdp' => 'Gobierno Digital',
        'titulo' => 'Arquitectura Segura en Gobiernos Locales',
        'modalidad' => 'presencial',
        'tipo_curso' => 'interno',
        'horas' => 20,
        'total_sesiones' => 4,
        'capacidad' => 10,
        'presupuesto_asignado' => 4000.00,
        'presupuesto_ejecutado' => 3000.00,
        'fecha_inicio' => '2026-04-01',
        'fecha_fin' => '2026-04-15',
    ]);

    $cursoB = Curso::factory()->for($docenteB, 'docente')->enCurso()->create([
        'codigo' => 'SIGC-EXEC-002',
        'codigo_pdp' => 'PDP-2026-102',
        'categoria_pdp' => 'Seguridad y Salud',
        'titulo' => 'Prevención de Riesgos Laborales SOMA',
        'modalidad' => 'virtual',
        'tipo_curso' => 'externo',
        'horas' => 30,
        'total_sesiones' => 4,
        'capacidad' => 20,
        'presupuesto_asignado' => 6000.00,
        'presupuesto_ejecutado' => 2000.00,
        'fecha_inicio' => '2026-05-01',
        'fecha_fin' => '2026-05-20',
        'acta_cerrada_en' => null,
    ]);

    // Inscripciones Curso A (Docente A): 1 aprobada certificada, 1 reprobada, 1 cancelada.
    $certificadaA = Inscripcion::factory()->for($cursoA, 'curso')->aprobado(18.0, 4)->create([
        'usuario_id' => $participante->id,
        'dni' => $participante->dni,
        'nombres' => 'ROSA',
        'paterno' => 'HUAMÁN',
        'materno' => 'QUISPE',
        'correo' => $participante->email,
        'unidad_organica' => UnidadMunicipal::OTI->value,
        'regimen_laboral' => 'CAS',
        'codigo_certificado' => 'CERT-2026-EXEC-001',
        'certificado_emitido_en' => now()->subHour(),
    ]);

    $reprobadaA = Inscripcion::factory()->for($cursoA, 'curso')->reprobado(10.0, 2)->create([
        'dni' => '71112222',
        'nombres' => 'CARLOS',
        'paterno' => 'MENDOZA',
        'materno' => 'SOTO',
        'unidad_organica' => UnidadMunicipal::RRHH->value,
        'regimen_laboral' => 'D.L. 728',
    ]);

    $canceladaA = Inscripcion::factory()->for($cursoA, 'curso')->cancelado()->create([
        'dni' => '79990000',
        'unidad_organica' => UnidadMunicipal::OTI->value,
        'regimen_laboral' => 'CAS',
    ]);

    // Inscripciones Curso B (Docente B): 1 aprobada certificada, 1 aprobada sin certificado, 1 en curso sin nota.
    $certificadaB = Inscripcion::factory()->for($cursoB, 'curso')->aprobado(16.0, 4)->create([
        'dni' => '72223333',
        'nombres' => 'LUCÍA',
        'paterno' => 'TORRES',
        'materno' => 'VEGA',
        'unidad_organica' => UnidadMunicipal::OTI->value,
        'regimen_laboral' => 'CAS',
        'codigo_certificado' => 'CERT-2026-EXEC-002',
        'certificado_emitido_en' => now(),
    ]);

    $aprobadaSinCertB = Inscripcion::factory()->for($cursoB, 'curso')->aprobado(16.0, 3)->create([
        'dni' => '73334444',
        'unidad_organica' => UnidadMunicipal::SOMA->value,
        'regimen_laboral' => 'CAS',
        'codigo_certificado' => null,
        'certificado_emitido_en' => null,
    ]);

    $enCursoB = Inscripcion::factory()->for($cursoB, 'curso')->enCurso(1)->create([
        'dni' => '75556666',
        'unidad_organica' => UnidadMunicipal::SOMA->value,
        'regimen_laboral' => 'D.L. 276',
        'nota_final' => null,
    ]);

    // Registros de asistencia en Curso A: presente (90m), justificado (estado=presente + justificado_en, 60m), falta (0m) y registro en inscripción cancelada (ignorado).
    RegistroAsistencia::factory()->for($cursoA, 'curso')->for($certificadaA, 'inscripcion')->create([
        'numero_sesion' => 1,
        'estado' => EstadoAsistencia::Presente->value,
        'minutos_presente' => 90,
        'minutos_asistidos' => 90,
        'justificado_en' => null,
    ]);
    RegistroAsistencia::factory()->for($cursoA, 'curso')->for($certificadaA, 'inscripcion')->create([
        'numero_sesion' => 2,
        'estado' => EstadoAsistencia::Presente->value,
        'minutos_presente' => 60,
        'minutos_asistidos' => 60,
        'justificacion' => 'Comisión oficial autorizada',
        'justificado_por' => $docenteA->id,
        'justificado_en' => now(),
    ]);
    RegistroAsistencia::factory()->for($cursoA, 'curso')->for($reprobadaA, 'inscripcion')->create([
        'numero_sesion' => 1,
        'estado' => EstadoAsistencia::Falta->value,
        'minutos_presente' => 0,
        'minutos_asistidos' => 0,
    ]);
    RegistroAsistencia::factory()->for($cursoA, 'curso')->for($canceladaA, 'inscripcion')->create([
        'numero_sesion' => 1,
        'estado' => EstadoAsistencia::Presente->value,
        'minutos_presente' => 120,
        'minutos_asistidos' => 120,
    ]);

    // Registros de asistencia en Curso B: tardanza (75m), parcial (30m), sin_salida (45m). Total global minutos válidos = 90 + 60 + 75 + 30 + 45 = 300m (5.0 horas).
    RegistroAsistencia::factory()->for($cursoB, 'curso')->for($certificadaB, 'inscripcion')->create([
        'numero_sesion' => 1,
        'estado' => EstadoAsistencia::Tardanza->value,
        'minutos_presente' => 75,
        'minutos_asistidos' => 75,
    ]);
    RegistroAsistencia::factory()->for($cursoB, 'curso')->for($aprobadaSinCertB, 'inscripcion')->create([
        'numero_sesion' => 1,
        'estado' => EstadoAsistencia::Parcial->value,
        'minutos_presente' => null,
        'minutos_asistidos' => 30,
    ]);
    RegistroAsistencia::factory()->for($cursoB, 'curso')->for($enCursoB, 'inscripcion')->create([
        'numero_sesion' => 1,
        'estado' => EstadoAsistencia::SinSalida->value,
        'minutos_presente' => 45,
        'minutos_asistidos' => 45,
    ]);

    // Avisos y materiales por curso
    AvisoCurso::factory()->for($cursoA, 'curso')->create([
        'enviado_por' => $docenteA->id,
        'cantidad_destinatarios' => 2,
    ]);
    AvisoCurso::factory()->for($cursoB, 'curso')->create([
        'enviado_por' => $docenteB->id,
        'cantidad_destinatarios' => 3,
    ]);

    MaterialCurso::factory()->for($cursoA, 'curso')->create();
    MaterialCurso::factory()->for($cursoB, 'curso')->count(2)->create();

    // Solicitudes de rol: 1 pendiente, 1 aprobada, 1 rechazada
    $solicitudPendiente = SolicitudRol::factory()->create([
        'usuario_id' => $participante->id,
        'rol_actual' => RolUsuario::Participante->value,
        'rol_solicitado' => RolUsuario::Docente->value,
        'motivo' => 'Designación oficial para dictar taller de transformación digital.',
        'referencia' => 'Memorándum N.° 045-2026-OTI',
        'estado' => SolicitudRol::ESTADO_PENDIENTE,
    ]);
    SolicitudRol::factory()->create([
        'usuario_id' => $docenteA->id,
        'rol_actual' => RolUsuario::Participante->value,
        'rol_solicitado' => RolUsuario::Docente->value,
        'estado' => SolicitudRol::ESTADO_APROBADA,
    ]);
    SolicitudRol::factory()->create([
        'usuario_id' => $participanteSinVerificar->id,
        'rol_actual' => RolUsuario::Participante->value,
        'rol_solicitado' => RolUsuario::Admin->value,
        'estado' => SolicitudRol::ESTADO_RECHAZADA,
    ]);

    return compact(
        'superAdmin',
        'adminRegular',
        'docenteA',
        'docenteB',
        'participante',
        'participanteSinVerificar',
        'cursoA',
        'cursoB',
        'solicitudPendiente',
    );
}

it('entrega al superadministrador analitica_ejecutiva global completa y gobernanza_sistema con solicitudes_rol en <= 10 consultas SQL', function (): void {
    $escenario = prepararEscenarioEjecutivoPanel();

    DB::flushQueryLog();
    DB::enableQueryLog();

    $respuesta = $this->actingAs($escenario['superAdmin'])->get(route('panel'));

    $consultasEjecutadas = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($consultasEjecutadas)->toBeLessThanOrEqual(10);

    $respuesta->assertOk()
        ->assertInertia(fn (AssertableInertia $pagina) => $pagina
            ->component('Panel')
            // Compatibilidad retroactiva de los 6 props existentes
            ->where('metricas.total_cursos', 2)
            ->where('metricas.cursos_abiertos', 0)
            ->where('metricas.cantidad_dictados', 2)
            ->where('metricas_pdp.pdp_total', 2)
            ->where('metricas_pdp.pdp_concluidos', 1)
            ->where('metricas_pdp.presupuesto_asignado', 10000)
            ->where('metricas_pdp.presupuesto_ejecutado', 5000)
            ->where('metricas_reporte.total_participantes', 5)
            ->where('metricas_reporte.certificados_emitidos', 2)
            ->has('cursos_dictados', 2)
            // Finanzas ejecutivas globales: asignado=10000, ejecutado=5000, saldo=5000, tasa=50%, 5 inscritos, 2 cert, 50h
            ->where('analitica_ejecutiva.finanzas.presupuesto_asignado', 10000)
            ->where('analitica_ejecutiva.finanzas.presupuesto_ejecutado', 5000)
            ->where('analitica_ejecutiva.finanzas.saldo_disponible', 5000)
            ->where('analitica_ejecutiva.finanzas.tasa_ejecucion_presupuestal', 50)
            ->where('analitica_ejecutiva.finanzas.costo_promedio_participante', 1000)
            ->where('analitica_ejecutiva.finanzas.costo_promedio_certificado', 2500)
            ->where('analitica_ejecutiva.finanzas.costo_promedio_hora', 100)
            ->has('analitica_ejecutiva.finanzas.cursos_tabla', 2)
            ->where('analitica_ejecutiva.finanzas.cursos_tabla.0.codigo', 'SIGC-EXEC-002')
            ->where('analitica_ejecutiva.finanzas.cursos_tabla.0.capacidad', 20)
            ->where('analitica_ejecutiva.finanzas.cursos_tabla.0.inscritos_activos', 3)
            ->where('analitica_ejecutiva.finanzas.cursos_tabla.0.vacantes_disponibles', 17)
            ->where('analitica_ejecutiva.finanzas.cursos_tabla.0.tasa_ocupacion', 15)
            ->where('analitica_ejecutiva.finanzas.cursos_tabla.0.aprobados', 2)
            ->where('analitica_ejecutiva.finanzas.cursos_tabla.0.certificados', 1)
            ->where('analitica_ejecutiva.finanzas.cursos_tabla.0.acta_cerrada', false)
            ->where('analitica_ejecutiva.finanzas.cursos_tabla.1.codigo', 'SIGC-EXEC-001')
            ->where('analitica_ejecutiva.finanzas.cursos_tabla.1.acta_cerrada', true)
            // Embudo académico: 30 vacantes, 5 activos, 2 con asistencia efectiva (certificadaA + certificadaB), 4 evaluados, 3 aprobados, 2 certificados, 1 cancelado
            ->where('analitica_ejecutiva.embudo.vacantes_ofertadas', 30)
            ->where('analitica_ejecutiva.embudo.inscritos_activos', 5)
            ->where('analitica_ejecutiva.embudo.con_asistencia_efectiva', 2)
            ->where('analitica_ejecutiva.embudo.evaluados', 4)
            ->where('analitica_ejecutiva.embudo.aprobados', 3)
            ->where('analitica_ejecutiva.embudo.certificados_emitidos', 2)
            ->where('analitica_ejecutiva.embudo.cancelados', 1)
            // Calidad académica y desglose exacto de asistencia separando justificado de presente
            ->where('analitica_ejecutiva.calidad_academica.promedio_nota_final', 15)
            ->where('analitica_ejecutiva.calidad_academica.actas_cerradas', 1)
            ->where('analitica_ejecutiva.calidad_academica.actas_pendientes', 1)
            ->where('analitica_ejecutiva.calidad_academica.horas_permanencia_efectiva', 5)
            ->where('analitica_ejecutiva.calidad_academica.total_avisos', 2)
            ->where('analitica_ejecutiva.calidad_academica.total_destinatarios_avisos', 5)
            ->where('analitica_ejecutiva.calidad_academica.total_materiales', 3)
            ->where('analitica_ejecutiva.calidad_academica.asistencia_por_estado', [
                'presente' => 1,
                'tardanza' => 1,
                'justificado' => 1,
                'parcial' => 1,
                'falta' => 1,
                'sin_salida' => 1,
            ])
            // Distribuciones: unidades orgánicas con etiqueta UnidadMunicipal y certificados como secundario
            ->where('analitica_ejecutiva.distribuciones.unidades_organicas.0.clave', 'OTI')
            ->where('analitica_ejecutiva.distribuciones.unidades_organicas.0.etiqueta', UnidadMunicipal::OTI->etiqueta())
            ->where('analitica_ejecutiva.distribuciones.unidades_organicas.0.total', 2)
            ->where('analitica_ejecutiva.distribuciones.unidades_organicas.0.secundario', 2)
            ->where('analitica_ejecutiva.distribuciones.unidades_organicas.0.porcentaje', 40)
            ->has('analitica_ejecutiva.distribuciones.regimenes_laborales', 3)
            ->has('analitica_ejecutiva.distribuciones.modalidades', 2)
            ->has('analitica_ejecutiva.distribuciones.tipos_curso', 2)
            ->has('analitica_ejecutiva.distribuciones.categorias_pdp', 2)
            // Actividad reciente
            ->has('analitica_ejecutiva.actividad_reciente.inscripciones_recientes', 5)
            ->where('analitica_ejecutiva.actividad_reciente.inscripciones_recientes.0.tipo_evento', 'inscripcion')
            ->has('analitica_ejecutiva.actividad_reciente.certificados_recientes', 2)
            ->where('analitica_ejecutiva.actividad_reciente.certificados_recientes.0.tipo_evento', 'certificado')
            ->where('analitica_ejecutiva.actividad_reciente.certificados_recientes.0.codigo_certificado', 'CERT-2026-EXEC-002')
            // Gobernanza exclusiva completa para SuperAdmin (6 usuarios en total: 1 superadmin, 1 admin, 2 docentes, 2 participantes)
            ->where('gobernanza_sistema.es_superadmin', true)
            ->where('gobernanza_sistema.usuarios.total', 6)
            ->where('gobernanza_sistema.usuarios.verificados', 5)
            ->where('gobernanza_sistema.usuarios.sin_verificar', 1)
            ->where('gobernanza_sistema.usuarios.tasa_verificacion', 83.3)
            ->where('gobernanza_sistema.usuarios.con_2fa_o_passkey', 3)
            ->where('gobernanza_sistema.usuarios.por_rol', [
                'superadmin' => 1,
                'admin' => 1,
                'docente' => 2,
                'participante' => 2,
            ])
            ->where('gobernanza_sistema.solicitudes_rol.pendientes', 1)
            ->where('gobernanza_sistema.solicitudes_rol.aprobadas', 1)
            ->where('gobernanza_sistema.solicitudes_rol.rechazadas', 1)
            ->has('gobernanza_sistema.solicitudes_rol.recientes_pendientes', 1)
            ->where('gobernanza_sistema.solicitudes_rol.recientes_pendientes.0.id', $escenario['solicitudPendiente']->id)
            ->where('gobernanza_sistema.solicitudes_rol.recientes_pendientes.0.solicitante_correo', 'rosa.huaman@mdsj.gob.pe')
            ->where('gobernanza_sistema.solicitudes_rol.recientes_pendientes.0.solicitante_unidad', 'OTI')
            ->where('gobernanza_sistema.solicitudes_rol.recientes_pendientes.0.rol_solicitado', 'docente'),
        );
});

it('entrega al administrador estándar analitica_ejecutiva y gobernanza_sistema.usuarios ocultando solicitudes_rol en null', function (): void {
    $escenario = prepararEscenarioEjecutivoPanel();

    $this->actingAs($escenario['adminRegular'])
        ->get(route('panel'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $pagina) => $pagina
            ->component('Panel')
            ->where('analitica_ejecutiva.finanzas.presupuesto_asignado', 10000)
            ->where('analitica_ejecutiva.finanzas.presupuesto_ejecutado', 5000)
            ->where('analitica_ejecutiva.embudo.inscritos_activos', 5)
            ->where('gobernanza_sistema.es_superadmin', false)
            ->where('gobernanza_sistema.usuarios.total', 6)
            ->where('gobernanza_sistema.usuarios.con_2fa_o_passkey', 3)
            ->where('gobernanza_sistema.solicitudes_rol', null),
        );
});

it('acota estrictamente analitica_ejecutiva a los cursos propios del docente y oculta gobernanza_sistema en null', function (): void {
    $escenario = prepararEscenarioEjecutivoPanel();

    $this->actingAs($escenario['docenteA'])
        ->get(route('panel'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $pagina) => $pagina
            ->component('Panel')
            ->where('gobernanza_sistema', null)
            // Solo Curso A: presupuesto 4000 / 3000, capacidad 10, 2 inscritos activos, 1 certificado, 20 horas
            ->where('analitica_ejecutiva.finanzas.presupuesto_asignado', 4000)
            ->where('analitica_ejecutiva.finanzas.presupuesto_ejecutado', 3000)
            ->where('analitica_ejecutiva.finanzas.saldo_disponible', 1000)
            ->where('analitica_ejecutiva.finanzas.tasa_ejecucion_presupuestal', 75)
            ->where('analitica_ejecutiva.finanzas.costo_promedio_participante', 1500)
            ->where('analitica_ejecutiva.finanzas.costo_promedio_certificado', 3000)
            ->where('analitica_ejecutiva.finanzas.costo_promedio_hora', 150)
            ->has('analitica_ejecutiva.finanzas.cursos_tabla', 1)
            ->where('analitica_ejecutiva.finanzas.cursos_tabla.0.codigo', 'SIGC-EXEC-001')
            // Embudo solo Curso A: 10 vacantes, 2 activos, 1 asistencia efectiva, 2 evaluados, 1 aprobado, 1 certificado, 1 cancelado
            ->where('analitica_ejecutiva.embudo.vacantes_ofertadas', 10)
            ->where('analitica_ejecutiva.embudo.inscritos_activos', 2)
            ->where('analitica_ejecutiva.embudo.con_asistencia_efectiva', 1)
            ->where('analitica_ejecutiva.embudo.evaluados', 2)
            ->where('analitica_ejecutiva.embudo.aprobados', 1)
            ->where('analitica_ejecutiva.embudo.certificados_emitidos', 1)
            ->where('analitica_ejecutiva.embudo.cancelados', 1)
            // Calidad académica solo Curso A: notas (18 + 10) / 2 = 14, 1 acta cerrada, 0 pendientes, 150 min = 2.5h, 1 aviso (2 dest), 1 material
            ->where('analitica_ejecutiva.calidad_academica.promedio_nota_final', 14)
            ->where('analitica_ejecutiva.calidad_academica.actas_cerradas', 1)
            ->where('analitica_ejecutiva.calidad_academica.actas_pendientes', 0)
            ->where('analitica_ejecutiva.calidad_academica.horas_permanencia_efectiva', 2.5)
            ->where('analitica_ejecutiva.calidad_academica.total_avisos', 1)
            ->where('analitica_ejecutiva.calidad_academica.total_destinatarios_avisos', 2)
            ->where('analitica_ejecutiva.calidad_academica.total_materiales', 1)
            ->where('analitica_ejecutiva.calidad_academica.asistencia_por_estado', [
                'presente' => 1,
                'tardanza' => 0,
                'justificado' => 1,
                'parcial' => 0,
                'falta' => 1,
                'sin_salida' => 0,
            ])
            // Distribuciones y actividad reciente sin fuga del Curso B
            ->has('analitica_ejecutiva.distribuciones.modalidades', 1)
            ->where('analitica_ejecutiva.distribuciones.modalidades.0.clave', 'presencial')
            ->has('analitica_ejecutiva.actividad_reciente.inscripciones_recientes', 2)
            ->has('analitica_ejecutiva.actividad_reciente.certificados_recientes', 1)
            ->where('analitica_ejecutiva.actividad_reciente.certificados_recientes.0.codigo_certificado', 'CERT-2026-EXEC-001'),
        );
});

it('retorna analitica_ejecutiva y gobernanza_sistema en null para el rol participante sin fuga de datos', function (): void {
    $escenario = prepararEscenarioEjecutivoPanel();
    Curso::factory()->create([
        'codigo' => 'SIGC-OPEN-001',
        'estado' => EstadoCurso::Abierto,
    ]);

    $this->actingAs($escenario['participante'])
        ->get(route('panel'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $pagina) => $pagina
            ->component('Panel')
            ->where('metricas.cantidad_dictados', 0)
            ->where('metricas.cantidad_inscritos_propios', 1)
            ->where('metricas_pdp', null)
            ->where('metricas_reporte', null)
            ->where('analitica_ejecutiva', null)
            ->where('gobernanza_sistema', null)
            ->has('inscripciones_participante', 1)
            ->where('inscripciones_participante.0.sesiones_asistidas', 2)
            ->has('cursos_abiertos', 1),
        );
});

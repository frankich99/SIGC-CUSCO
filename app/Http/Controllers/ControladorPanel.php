<?php

namespace App\Http\Controllers;

use App\Enums\EstadoAsistencia;
use App\Enums\EstadoCurso;
use App\Enums\EstadoInscripcion;
use App\Enums\RolUsuario;
use App\Enums\UnidadMunicipal;
use App\Models\Curso;
use App\Models\Inscripcion;
use App\Models\SolicitudRol;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ControladorPanel extends Controller
{
    /**
     * Panel institucional principal con métricas PDP, estadísticas, analítica ejecutiva, gobernanza y cursos propios.
     */
    public function __invoke(Request $solicitud): Response
    {
        /** @var Usuario $usuario */
        $usuario = $solicitud->user();

        $esSuperAdmin = $usuario->esSuperAdmin();
        $esAdmin = $usuario->esAdmin();
        $esDocente = $usuario->esDocente();
        $esGestorODocente = $esAdmin || $esDocente;

        /** @var EloquentCollection<int, Curso> $cursosAlcance */
        $cursosAlcance = new EloquentCollection;

        if ($esGestorODocente) {
            $cursosAlcance = Curso::query()
                ->withCount([
                    'inscripciones' => fn ($consulta) => $consulta->where('estado', '!=', EstadoInscripcion::Cancelado->value),
                    'inscripciones as aprobados_count' => fn ($consulta) => $consulta->where('estado', EstadoInscripcion::Aprobado->value),
                    'inscripciones as certificados_count' => fn ($consulta) => $consulta
                        ->where('estado', '!=', EstadoInscripcion::Cancelado->value)
                        ->whereNotNull('codigo_certificado'),
                ])
                ->when($esDocente, fn ($consulta) => $consulta->where('docente_id', $usuario->id))
                ->latest('id')
                ->take(20)
                ->get();
        }

        $cursosAbiertos = $this->resolverCursosAbiertos($esAdmin, $cursosAlcance);

        $inscripcionesParticipante = Inscripcion::query()
            ->withCount([
                'registrosAsistencia as asistencias_contabilizadas_count' => fn ($consulta) => $consulta
                    ->whereIn('estado', EstadoAsistencia::valoresContabilizados()),
            ])
            ->where('usuario_id', $usuario->id)
            ->where('estado', '!=', EstadoInscripcion::Cancelado->value)
            ->latest('id')
            ->get();

        $cursosDeInscripciones = $this->hidratarCursosEnInscripciones(
            $inscripcionesParticipante,
            $cursosAlcance,
            $cursosAbiertos,
        );

        $this->hidratarDocentesEnLote($cursosAlcance, $cursosAbiertos, $cursosDeInscripciones);

        $inscripcionesParticipante->each(function (Inscripcion $inscripcion): void {
            $conteo = $inscripcion->getAttribute('asistencias_contabilizadas_count');
            $inscripcion->sesiones_asistidas = is_numeric($conteo) ? (int) $conteo : 0;
            $inscripcion->makeHidden('asistencias_contabilizadas_count');
        });

        $cursosTabla = [];
        if ($esGestorODocente) {
            foreach ($cursosAlcance as $cursoItem) {
                $cursosTabla[] = $this->construirFilaTablaCurso($cursoItem);
            }

            $cursosAlcance->each(function (Curso $curso): void {
                $curso->makeHidden(['aprobados_count', 'certificados_count']);
            });
        }

        $cursosDictados = $esGestorODocente
            ? $cursosAlcance->take(6)->values()
            : [];

        $metricasPdp = null;
        $metricasReporte = null;
        $analiticaEjecutiva = null;
        $gobernanzaSistema = null;
        $totalCursosGlobal = 0;
        $cursosAbiertosGlobal = 0;
        $cantidadDictados = 0;

        if ($esGestorODocente) {
            $kpis = $this->consultarSnapshotKpis($usuario, $esAdmin, $esSuperAdmin, $esDocente);
            $distribuciones = $this->consultarDistribuciones($usuario, $esDocente);
            $actividadReciente = $this->consultarActividadReciente($usuario, $esDocente);

            $totalCursosAlcance = $kpis['cursos_total'];
            $cursosAbiertosAlcance = $kpis['cursos_abiertos_alcance'];
            $pdpTotal = $kpis['pdp_total'];
            $pdpConcluidos = $kpis['pdp_concluidos'];
            $tasaEjecucionPdp = $pdpTotal > 0 ? round(($pdpConcluidos / $pdpTotal) * 100, 1) : 0.0;

            $presupuestoAsignado = $kpis['presupuesto_asignado'];
            $presupuestoEjecutado = $kpis['presupuesto_ejecutado'];
            $horasTotales = $kpis['horas_totales'];
            $vacantesOfertadas = $kpis['vacantes_ofertadas'];
            $actasCerradas = $kpis['actas_cerradas'];

            if ($esAdmin) {
                $totalCursosGlobal = $totalCursosAlcance;
                $cursosAbiertosGlobal = $cursosAbiertosAlcance;
            } else {
                $totalCursosGlobal = $kpis['global_total_cursos'];
                $cursosAbiertosGlobal = $kpis['global_cursos_abiertos'];
            }
            $cantidadDictados = $totalCursosAlcance;

            $metricasPdp = [
                'pdp_total' => $pdpTotal,
                'pdp_concluidos' => $pdpConcluidos,
                'tasa_ejecucion_pdp' => $tasaEjecucionPdp,
                'presupuesto_asignado' => $presupuestoAsignado,
                'presupuesto_ejecutado' => $presupuestoEjecutado,
                'horas_totales_formacion' => $horasTotales,
                'desglose_unidades' => array_map(
                    static fn (array $fila): array => [
                        'unidad_organica' => $fila['clave'],
                        'total' => $fila['total'],
                    ],
                    array_slice($distribuciones['unidades_organicas'], 0, 6),
                ),
                'desglose_modalidad' => array_map(
                    static fn (array $fila): array => [
                        'modalidad' => $fila['clave'],
                        'total' => $fila['total'],
                    ],
                    $distribuciones['modalidades'],
                ),
            ];

            $totalParticipantes = $kpis['ins_total_activas'];
            $participantesUnicos = $kpis['ins_participantes_unicos'];
            $cantidadAprobados = $kpis['ins_aprobados'];
            $cantidadReprobados = $kpis['ins_reprobados'];
            $cantidadEvaluadosReporte = $cantidadAprobados + $cantidadReprobados;
            $evaluadosEmbudo = $kpis['ins_evaluados_embudo'];
            $canceladosInscripcion = $kpis['ins_cancelados'];
            $tasaAprobacion = $cantidadEvaluadosReporte > 0
                ? round(($cantidadAprobados / $cantidadEvaluadosReporte) * 100, 1)
                : 0.0;
            $certificadosEmitidos = $kpis['ins_certificados'];
            $totalSesionesPosibles = $kpis['ins_total_posible'];
            $promedioNotaFinal = $kpis['ins_promedio_nota'];

            $asistenciasContabilizadas = $kpis['asis_contabilizadas'];
            $conAsistenciaEfectiva = $kpis['asis_con_efectiva'];
            $minutosPermanencia = $kpis['asis_minutos_permanencia'];

            $tasaAsistenciaPromedio = $totalSesionesPosibles > 0
                ? min(100.0, round(($asistenciasContabilizadas / $totalSesionesPosibles) * 100, 1))
                : 0.0;

            $metricasReporte = [
                'total_participantes' => $totalParticipantes,
                'participantes_unicos' => $participantesUnicos,
                'cantidad_aprobados' => $cantidadAprobados,
                'cantidad_reprobados' => $cantidadReprobados,
                'cantidad_en_progreso' => max(0, $totalParticipantes - $cantidadEvaluadosReporte),
                'tasa_aprobacion' => $tasaAprobacion,
                'certificados_emitidos' => $certificadosEmitidos,
                'asistencias_contabilizadas' => $asistenciasContabilizadas,
                'tasa_asistencia_promedio' => $tasaAsistenciaPromedio,
                'cursos_por_estado' => [
                    'abierto' => $cursosAbiertosAlcance,
                    'en_curso' => $kpis['cursos_en_curso'],
                    'concluido' => $kpis['cursos_concluidos'],
                    'cancelado' => $kpis['cursos_cancelados'],
                ],
            ];

            $analiticaEjecutiva = [
                'finanzas' => [
                    'presupuesto_asignado' => $presupuestoAsignado,
                    'presupuesto_ejecutado' => $presupuestoEjecutado,
                    'saldo_disponible' => round($presupuestoAsignado - $presupuestoEjecutado, 2),
                    'tasa_ejecucion_presupuestal' => $presupuestoAsignado > 0
                        ? round(($presupuestoEjecutado / $presupuestoAsignado) * 100, 1)
                        : 0.0,
                    'costo_promedio_participante' => $totalParticipantes > 0
                        ? round($presupuestoEjecutado / $totalParticipantes, 2)
                        : 0.0,
                    'costo_promedio_certificado' => $certificadosEmitidos > 0
                        ? round($presupuestoEjecutado / $certificadosEmitidos, 2)
                        : 0.0,
                    'costo_promedio_hora' => $horasTotales > 0
                        ? round($presupuestoEjecutado / $horasTotales, 2)
                        : 0.0,
                    'cursos_tabla' => $cursosTabla,
                ],
                'embudo' => [
                    'vacantes_ofertadas' => $vacantesOfertadas,
                    'inscritos_activos' => $totalParticipantes,
                    'con_asistencia_efectiva' => $conAsistenciaEfectiva,
                    'evaluados' => $evaluadosEmbudo,
                    'aprobados' => $cantidadAprobados,
                    'certificados_emitidos' => $certificadosEmitidos,
                    'cancelados' => $canceladosInscripcion,
                ],
                'calidad_academica' => [
                    'promedio_nota_final' => $promedioNotaFinal,
                    'actas_cerradas' => $actasCerradas,
                    'actas_pendientes' => max(0, $totalCursosAlcance - $actasCerradas),
                    'horas_permanencia_efectiva' => round($minutosPermanencia / 60, 1),
                    'total_avisos' => $kpis['avisos_total'],
                    'total_destinatarios_avisos' => $kpis['avisos_destinatarios'],
                    'total_materiales' => $kpis['materiales_total'],
                    'asistencia_por_estado' => [
                        'presente' => $kpis['asis_presente'],
                        'tardanza' => $kpis['asis_tardanza'],
                        'justificado' => $kpis['asis_justificado'],
                        'parcial' => $kpis['asis_parcial'],
                        'falta' => $kpis['asis_falta'],
                        'sin_salida' => $kpis['asis_sin_salida'],
                    ],
                ],
                'distribuciones' => $distribuciones,
                'actividad_reciente' => $actividadReciente,
            ];

            if ($esAdmin) {
                $gobernanzaSistema = $this->construirGobernanzaSistema($kpis, $esSuperAdmin);
            }
        } else {
            /** @var object{total_cursos: int|numeric-string|null, cursos_abiertos: int|numeric-string|null}|null $resumenGlobal */
            $resumenGlobal = Curso::query()
                ->toBase()
                ->selectRaw(
                    'COUNT(*) as total_cursos,
                    COALESCE(SUM(CASE WHEN estado = ? THEN 1 ELSE 0 END), 0) as cursos_abiertos',
                    [EstadoCurso::Abierto->value],
                )
                ->first();

            $totalCursosGlobal = $resumenGlobal !== null ? (int) $resumenGlobal->total_cursos : 0;
            $cursosAbiertosGlobal = $resumenGlobal !== null ? (int) $resumenGlobal->cursos_abiertos : 0;
        }

        return Inertia::render('Panel', [
            'metricas' => [
                'total_cursos' => $totalCursosGlobal,
                'cursos_abiertos' => $cursosAbiertosGlobal,
                'cantidad_dictados' => $cantidadDictados,
                'cantidad_inscritos_propios' => count($inscripcionesParticipante),
            ],
            'metricas_pdp' => $metricasPdp,
            'metricas_reporte' => $metricasReporte,
            'cursos_dictados' => $cursosDictados,
            'inscripciones_participante' => $inscripcionesParticipante,
            'cursos_abiertos' => $cursosAbiertos,
            'analitica_ejecutiva' => $analiticaEjecutiva,
            'gobernanza_sistema' => $gobernanzaSistema,
        ]);
    }

    /**
     * Reutiliza los cursos globales recién cargados para Admin/SuperAdmin cuando ya cubren los 6 abiertos más recientes.
     *
     * @param  EloquentCollection<int, Curso>  $cursosAlcance
     * @return EloquentCollection<int, Curso>
     */
    private function resolverCursosAbiertos(bool $esAdmin, EloquentCollection $cursosAlcance): EloquentCollection
    {
        if ($esAdmin) {
            $abiertosEnAlcance = $cursosAlcance
                ->filter(static function (Curso $curso): bool {
                    $estado = $curso->estado instanceof EstadoCurso
                        ? $curso->estado->value
                        : (string) $curso->estado;

                    return $estado === EstadoCurso::Abierto->value;
                })
                ->values();

            if ($cursosAlcance->count() < 20 || $abiertosEnAlcance->count() >= 6) {
                return $abiertosEnAlcance->take(6)->values();
            }
        }

        return Curso::query()
            ->withCount([
                'inscripciones' => fn ($consulta) => $consulta->where('estado', '!=', EstadoInscripcion::Cancelado->value),
            ])
            ->where('estado', EstadoCurso::Abierto->value)
            ->latest('id')
            ->take(6)
            ->get();
    }

    /**
     * Asocia la relación curso a las inscripciones propias reutilizando modelos en memoria antes de consultar faltantes.
     *
     * @param  EloquentCollection<int, Inscripcion>  $inscripciones
     * @param  EloquentCollection<int, Curso>  $cursosAlcance
     * @param  EloquentCollection<int, Curso>  $cursosAbiertos
     * @return EloquentCollection<int, Curso>
     */
    private function hidratarCursosEnInscripciones(
        EloquentCollection $inscripciones,
        EloquentCollection $cursosAlcance,
        EloquentCollection $cursosAbiertos,
    ): EloquentCollection {
        if ($inscripciones->isEmpty()) {
            return new EloquentCollection;
        }

        /** @var array<int, Curso> $mapaCursos */
        $mapaCursos = [];
        foreach ($cursosAlcance as $curso) {
            $mapaCursos[(int) $curso->id] = $curso;
        }
        foreach ($cursosAbiertos as $curso) {
            $mapaCursos[(int) $curso->id] = $curso;
        }

        $idsFaltantes = [];
        foreach ($inscripciones as $inscripcion) {
            $cursoId = (int) $inscripcion->curso_id;
            if (! isset($mapaCursos[$cursoId])) {
                $idsFaltantes[$cursoId] = $cursoId;
            }
        }

        /** @var EloquentCollection<int, Curso> $cursosAdicionales */
        $cursosAdicionales = new EloquentCollection;
        if ($idsFaltantes !== []) {
            $cursosAdicionales = Curso::query()
                ->whereIn('id', array_values($idsFaltantes))
                ->get();

            foreach ($cursosAdicionales as $cursoAdicional) {
                $mapaCursos[(int) $cursoAdicional->id] = $cursoAdicional;
            }
        }

        foreach ($inscripciones as $inscripcion) {
            $cursoRelacionado = $mapaCursos[(int) $inscripcion->curso_id] ?? null;
            if ($cursoRelacionado !== null) {
                $inscripcion->setRelation('curso', $cursoRelacionado);
            }
        }

        return $cursosAdicionales;
    }

    /**
     * Hidrata en un solo SELECT los docentes de todas las colecciones de cursos involucradas en el panel.
     *
     * @param  EloquentCollection<int, Curso>  ...$coleccionesCursos
     */
    private function hidratarDocentesEnLote(EloquentCollection ...$coleccionesCursos): void
    {
        $idsDocentes = [];
        foreach ($coleccionesCursos as $coleccion) {
            foreach ($coleccion as $curso) {
                if ($curso->docente_id !== null) {
                    $docenteId = (int) $curso->docente_id;
                    $idsDocentes[$docenteId] = $docenteId;
                }
            }
        }

        $docentesPorId = $idsDocentes !== []
            ? Usuario::query()
                ->whereIn('id', array_values($idsDocentes))
                ->get(['id', 'name', 'paterno', 'materno'])
                ->keyBy('id')
            : new EloquentCollection;

        foreach ($coleccionesCursos as $coleccion) {
            foreach ($coleccion as $curso) {
                $docente = $curso->docente_id !== null
                    ? $docentesPorId->get((int) $curso->docente_id)
                    : null;
                $curso->setRelation('docente', $docente);
            }
        }
    }

    /**
     * Construye una fila normalizada para la tabla financiera y operativa de capacitaciones.
     *
     * @return array{
     *     id: int,
     *     codigo: string,
     *     codigo_pdp: string|null,
     *     categoria_pdp: string,
     *     titulo: string,
     *     docente: string,
     *     estado: string,
     *     modalidad: string,
     *     tipo_curso: string,
     *     horas: int,
     *     total_sesiones: int,
     *     capacidad: int,
     *     inscritos_activos: int,
     *     vacantes_disponibles: int,
     *     tasa_ocupacion: float,
     *     aprobados: int,
     *     certificados: int,
     *     presupuesto_asignado: float,
     *     presupuesto_ejecutado: float,
     *     saldo_presupuestal: float,
     *     porcentaje_ejecucion: float,
     *     costo_por_inscrito: float,
     *     fecha_inicio: string,
     *     fecha_fin: string,
     *     acta_cerrada: bool
     * }
     */
    private function construirFilaTablaCurso(Curso $curso): array
    {
        $capacidad = (int) $curso->capacidad;
        $conteoInscritos = $curso->getAttribute('inscripciones_count');
        $conteoAprobados = $curso->getAttribute('aprobados_count');
        $conteoCertificados = $curso->getAttribute('certificados_count');

        $inscritosActivos = is_numeric($conteoInscritos) ? (int) $conteoInscritos : 0;
        $aprobados = is_numeric($conteoAprobados) ? (int) $conteoAprobados : 0;
        $certificados = is_numeric($conteoCertificados) ? (int) $conteoCertificados : 0;

        $asignado = round((float) $curso->presupuesto_asignado, 2);
        $ejecutado = round((float) $curso->presupuesto_ejecutado, 2);
        $estadoValor = $curso->estado instanceof EstadoCurso
            ? $curso->estado->value
            : (string) $curso->estado;

        return [
            'id' => (int) $curso->id,
            'codigo' => (string) $curso->codigo,
            'codigo_pdp' => $curso->codigo_pdp !== null ? (string) $curso->codigo_pdp : null,
            'categoria_pdp' => (string) $curso->categoria_pdp,
            'titulo' => (string) $curso->titulo,
            'docente' => (string) $curso->nombre_docente_mostrar,
            'estado' => $estadoValor,
            'modalidad' => (string) $curso->modalidad,
            'tipo_curso' => (string) $curso->tipo_curso,
            'horas' => (int) $curso->horas,
            'total_sesiones' => (int) $curso->total_sesiones,
            'capacidad' => $capacidad,
            'inscritos_activos' => $inscritosActivos,
            'vacantes_disponibles' => max(0, $capacidad - $inscritosActivos),
            'tasa_ocupacion' => $capacidad > 0 ? round(($inscritosActivos / $capacidad) * 100, 1) : 0.0,
            'aprobados' => $aprobados,
            'certificados' => $certificados,
            'presupuesto_asignado' => $asignado,
            'presupuesto_ejecutado' => $ejecutado,
            'saldo_presupuestal' => round($asignado - $ejecutado, 2),
            'porcentaje_ejecucion' => $asignado > 0 ? round(($ejecutado / $asignado) * 100, 1) : 0.0,
            'costo_por_inscrito' => $inscritosActivos > 0 ? round($ejecutado / $inscritosActivos, 2) : 0.0,
            'fecha_inicio' => $curso->fecha_inicio->format('Y-m-d'),
            'fecha_fin' => $curso->fecha_fin->format('Y-m-d'),
            'acta_cerrada' => $curso->actaEstaCerrada(),
        ];
    }

    /**
     * Ejecuta una única consulta escalar CROSS JOIN para obtener todos los KPIs académicos, financieros y de gobernanza.
     *
     * @return array{
     *     cursos_total: int,
     *     pdp_total: int,
     *     pdp_concluidos: int,
     *     presupuesto_asignado: float,
     *     presupuesto_ejecutado: float,
     *     horas_totales: int,
     *     vacantes_ofertadas: int,
     *     cursos_abiertos_alcance: int,
     *     cursos_en_curso: int,
     *     cursos_concluidos: int,
     *     cursos_cancelados: int,
     *     actas_cerradas: int,
     *     global_total_cursos: int,
     *     global_cursos_abiertos: int,
     *     ins_total_activas: int,
     *     ins_cancelados: int,
     *     ins_participantes_unicos: int,
     *     ins_aprobados: int,
     *     ins_reprobados: int,
     *     ins_evaluados_embudo: int,
     *     ins_certificados: int,
     *     ins_total_posible: int,
     *     ins_promedio_nota: float,
     *     asis_contabilizadas: int,
     *     asis_con_efectiva: int,
     *     asis_minutos_permanencia: int,
     *     asis_presente: int,
     *     asis_tardanza: int,
     *     asis_justificado: int,
     *     asis_parcial: int,
     *     asis_falta: int,
     *     asis_sin_salida: int,
     *     avisos_total: int,
     *     avisos_destinatarios: int,
     *     materiales_total: int,
     *     usr_total: int,
     *     usr_verificados: int,
     *     usr_2fa_passkey: int,
     *     usr_superadmin: int,
     *     usr_admin: int,
     *     usr_docente: int,
     *     usr_participante: int,
     *     sol_pendientes: int,
     *     sol_aprobadas: int,
     *     sol_rechazadas: int
     * }
     */
    private function consultarSnapshotKpis(
        Usuario $usuario,
        bool $esAdmin,
        bool $esSuperAdmin,
        bool $esDocente,
    ): array {
        $subCursos = DB::table('cursos')
            ->when($esDocente, fn (QueryBuilder $consulta) => $consulta->where('cursos.docente_id', $usuario->id))
            ->selectRaw(
                'COUNT(*) as cursos_total,
                COALESCE(SUM(CASE WHEN codigo_pdp IS NOT NULL THEN 1 ELSE 0 END), 0) as pdp_total,
                COALESCE(SUM(CASE WHEN codigo_pdp IS NOT NULL AND estado = ? THEN 1 ELSE 0 END), 0) as pdp_concluidos,
                COALESCE(SUM(presupuesto_asignado), 0) as presupuesto_asignado,
                COALESCE(SUM(presupuesto_ejecutado), 0) as presupuesto_ejecutado,
                COALESCE(SUM(horas), 0) as horas_totales,
                COALESCE(SUM(capacidad), 0) as vacantes_ofertadas,
                COALESCE(SUM(CASE WHEN estado = ? THEN 1 ELSE 0 END), 0) as cursos_abiertos_alcance,
                COALESCE(SUM(CASE WHEN estado = ? THEN 1 ELSE 0 END), 0) as cursos_en_curso,
                COALESCE(SUM(CASE WHEN estado = ? THEN 1 ELSE 0 END), 0) as cursos_concluidos,
                COALESCE(SUM(CASE WHEN estado = ? THEN 1 ELSE 0 END), 0) as cursos_cancelados,
                COALESCE(SUM(CASE WHEN acta_cerrada_en IS NOT NULL THEN 1 ELSE 0 END), 0) as actas_cerradas',
                [
                    EstadoCurso::Concluido->value,
                    EstadoCurso::Abierto->value,
                    EstadoCurso::EnCurso->value,
                    EstadoCurso::Concluido->value,
                    EstadoCurso::Cancelado->value,
                ],
            );

        $cancelado = EstadoInscripcion::Cancelado->value;
        $aprobado = EstadoInscripcion::Aprobado->value;
        $reprobado = EstadoInscripcion::Reprobado->value;

        $subInscripciones = DB::table('inscripciones')
            ->join('cursos', 'cursos.id', '=', 'inscripciones.curso_id')
            ->when($esDocente, fn (QueryBuilder $consulta) => $consulta->where('cursos.docente_id', $usuario->id))
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN inscripciones.estado != ? THEN 1 ELSE 0 END), 0) as ins_total_activas,
                COALESCE(SUM(CASE WHEN inscripciones.estado = ? THEN 1 ELSE 0 END), 0) as ins_cancelados,
                COUNT(DISTINCT CASE WHEN inscripciones.estado != ? THEN inscripciones.dni END) as ins_participantes_unicos,
                COALESCE(SUM(CASE WHEN inscripciones.estado = ? THEN 1 ELSE 0 END), 0) as ins_aprobados,
                COALESCE(SUM(CASE WHEN inscripciones.estado = ? THEN 1 ELSE 0 END), 0) as ins_reprobados,
                COALESCE(SUM(CASE WHEN inscripciones.estado IN (?, ?) OR (inscripciones.estado != ? AND inscripciones.nota_final IS NOT NULL) THEN 1 ELSE 0 END), 0) as ins_evaluados_embudo,
                COALESCE(SUM(CASE WHEN inscripciones.estado != ? AND inscripciones.codigo_certificado IS NOT NULL THEN 1 ELSE 0 END), 0) as ins_certificados,
                COALESCE(SUM(CASE WHEN inscripciones.estado != ? THEN (CASE WHEN cursos.total_sesiones > 0 THEN cursos.total_sesiones ELSE 4 END) ELSE 0 END), 0) as ins_total_posible,
                AVG(CASE WHEN inscripciones.estado != ? THEN inscripciones.nota_final END) as ins_promedio_nota',
                [
                    $cancelado,
                    $cancelado,
                    $cancelado,
                    $aprobado,
                    $reprobado,
                    $aprobado,
                    $reprobado,
                    $cancelado,
                    $cancelado,
                    $cancelado,
                    $cancelado,
                ],
            );

        $presente = EstadoAsistencia::Presente->value;
        $tardanza = EstadoAsistencia::Tardanza->value;
        $parcial = EstadoAsistencia::Parcial->value;
        $falta = EstadoAsistencia::Falta->value;
        $sinSalida = EstadoAsistencia::SinSalida->value;

        $subAsistencia = DB::table('registros_asistencia')
            ->join('inscripciones', 'inscripciones.id', '=', 'registros_asistencia.inscripcion_id')
            ->join('cursos', 'cursos.id', '=', 'registros_asistencia.curso_id')
            ->when($esDocente, fn (QueryBuilder $consulta) => $consulta->where('cursos.docente_id', $usuario->id))
            ->where('inscripciones.estado', '!=', $cancelado)
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN registros_asistencia.estado IN (?, ?) THEN 1 ELSE 0 END), 0) as asis_contabilizadas,
                COUNT(DISTINCT CASE WHEN registros_asistencia.estado IN (?, ?) THEN registros_asistencia.inscripcion_id END) as asis_con_efectiva,
                COALESCE(SUM(CASE WHEN COALESCE(registros_asistencia.minutos_presente, 0) > 0 THEN registros_asistencia.minutos_presente ELSE COALESCE(registros_asistencia.minutos_asistidos, 0) END), 0) as asis_minutos_permanencia,
                COALESCE(SUM(CASE WHEN registros_asistencia.estado = ? AND registros_asistencia.justificado_en IS NULL THEN 1 ELSE 0 END), 0) as asis_presente,
                COALESCE(SUM(CASE WHEN registros_asistencia.estado = ? AND registros_asistencia.justificado_en IS NULL THEN 1 ELSE 0 END), 0) as asis_tardanza,
                COALESCE(SUM(CASE WHEN registros_asistencia.justificado_en IS NOT NULL THEN 1 ELSE 0 END), 0) as asis_justificado,
                COALESCE(SUM(CASE WHEN registros_asistencia.estado = ? AND registros_asistencia.justificado_en IS NULL THEN 1 ELSE 0 END), 0) as asis_parcial,
                COALESCE(SUM(CASE WHEN registros_asistencia.estado = ? AND registros_asistencia.justificado_en IS NULL THEN 1 ELSE 0 END), 0) as asis_falta,
                COALESCE(SUM(CASE WHEN registros_asistencia.estado = ? AND registros_asistencia.justificado_en IS NULL THEN 1 ELSE 0 END), 0) as asis_sin_salida',
                [
                    $presente,
                    $tardanza,
                    $presente,
                    $tardanza,
                    $presente,
                    $tardanza,
                    $parcial,
                    $falta,
                    $sinSalida,
                ],
            );

        $subAvisos = DB::table('avisos_curso')
            ->when(
                $esDocente,
                fn (QueryBuilder $consulta) => $consulta
                    ->join('cursos', 'cursos.id', '=', 'avisos_curso.curso_id')
                    ->where('cursos.docente_id', $usuario->id),
            )
            ->selectRaw(
                'COUNT(*) as avisos_total,
                COALESCE(SUM(avisos_curso.cantidad_destinatarios), 0) as avisos_destinatarios',
            );

        $subMateriales = DB::table('materiales_curso')
            ->when(
                $esDocente,
                fn (QueryBuilder $consulta) => $consulta
                    ->join('cursos', 'cursos.id', '=', 'materiales_curso.curso_id')
                    ->where('cursos.docente_id', $usuario->id),
            )
            ->selectRaw('COUNT(*) as materiales_total');

        $columnasSelect = ['c.*', 'i.*', 'a.*', 'av.*', 'm.*'];

        $consultaConsolidada = DB::query()
            ->fromSub($subCursos, 'c')
            ->crossJoinSub($subInscripciones, 'i')
            ->crossJoinSub($subAsistencia, 'a')
            ->crossJoinSub($subAvisos, 'av')
            ->crossJoinSub($subMateriales, 'm');

        if ($esDocente) {
            $subGlobal = DB::table('cursos')
                ->selectRaw(
                    'COUNT(*) as global_total_cursos,
                    COALESCE(SUM(CASE WHEN estado = ? THEN 1 ELSE 0 END), 0) as global_cursos_abiertos',
                    [EstadoCurso::Abierto->value],
                );

            $consultaConsolidada->crossJoinSub($subGlobal, 'g');
            $columnasSelect[] = 'g.*';
        }

        if ($esAdmin) {
            $subUsuarios = DB::table('users')
                ->selectRaw(
                    'COUNT(*) as usr_total,
                    COALESCE(SUM(CASE WHEN users.email_verified_at IS NOT NULL THEN 1 ELSE 0 END), 0) as usr_verificados,
                    COALESCE(SUM(CASE WHEN users.two_factor_confirmed_at IS NOT NULL OR EXISTS (SELECT 1 FROM passkeys WHERE passkeys.user_id = users.id) THEN 1 ELSE 0 END), 0) as usr_2fa_passkey,
                    COALESCE(SUM(CASE WHEN users.rol = ? THEN 1 ELSE 0 END), 0) as usr_superadmin,
                    COALESCE(SUM(CASE WHEN users.rol = ? THEN 1 ELSE 0 END), 0) as usr_admin,
                    COALESCE(SUM(CASE WHEN users.rol = ? THEN 1 ELSE 0 END), 0) as usr_docente,
                    COALESCE(SUM(CASE WHEN users.rol = ? THEN 1 ELSE 0 END), 0) as usr_participante',
                    [
                        RolUsuario::SuperAdmin->value,
                        RolUsuario::Admin->value,
                        RolUsuario::Docente->value,
                        RolUsuario::Participante->value,
                    ],
                );

            $consultaConsolidada->crossJoinSub($subUsuarios, 'u');
            $columnasSelect[] = 'u.*';

            if ($esSuperAdmin) {
                $subSolicitudes = DB::table('solicitudes_rol')
                    ->selectRaw(
                        'COALESCE(SUM(CASE WHEN estado = ? THEN 1 ELSE 0 END), 0) as sol_pendientes,
                        COALESCE(SUM(CASE WHEN estado = ? THEN 1 ELSE 0 END), 0) as sol_aprobadas,
                        COALESCE(SUM(CASE WHEN estado = ? THEN 1 ELSE 0 END), 0) as sol_rechazadas',
                        [
                            SolicitudRol::ESTADO_PENDIENTE,
                            SolicitudRol::ESTADO_APROBADA,
                            SolicitudRol::ESTADO_RECHAZADA,
                        ],
                    );

                $consultaConsolidada->crossJoinSub($subSolicitudes, 'sr');
                $columnasSelect[] = 'sr.*';
            }
        }

        $fila = $consultaConsolidada
            ->selectRaw(implode(', ', $columnasSelect))
            ->first();

        $datos = $fila !== null ? (array) $fila : [];

        $entero = static function (string $clave) use ($datos): int {
            $valor = $datos[$clave] ?? 0;

            return is_numeric($valor) ? (int) $valor : 0;
        };

        $decimal = static function (string $clave) use ($datos): float {
            $valor = $datos[$clave] ?? 0.0;

            return is_numeric($valor) ? round((float) $valor, 2) : 0.0;
        };

        return [
            'cursos_total' => $entero('cursos_total'),
            'pdp_total' => $entero('pdp_total'),
            'pdp_concluidos' => $entero('pdp_concluidos'),
            'presupuesto_asignado' => $decimal('presupuesto_asignado'),
            'presupuesto_ejecutado' => $decimal('presupuesto_ejecutado'),
            'horas_totales' => $entero('horas_totales'),
            'vacantes_ofertadas' => $entero('vacantes_ofertadas'),
            'cursos_abiertos_alcance' => $entero('cursos_abiertos_alcance'),
            'cursos_en_curso' => $entero('cursos_en_curso'),
            'cursos_concluidos' => $entero('cursos_concluidos'),
            'cursos_cancelados' => $entero('cursos_cancelados'),
            'actas_cerradas' => $entero('actas_cerradas'),
            'global_total_cursos' => $entero('global_total_cursos'),
            'global_cursos_abiertos' => $entero('global_cursos_abiertos'),
            'ins_total_activas' => $entero('ins_total_activas'),
            'ins_cancelados' => $entero('ins_cancelados'),
            'ins_participantes_unicos' => $entero('ins_participantes_unicos'),
            'ins_aprobados' => $entero('ins_aprobados'),
            'ins_reprobados' => $entero('ins_reprobados'),
            'ins_evaluados_embudo' => $entero('ins_evaluados_embudo'),
            'ins_certificados' => $entero('ins_certificados'),
            'ins_total_posible' => $entero('ins_total_posible'),
            'ins_promedio_nota' => isset($datos['ins_promedio_nota']) && is_numeric($datos['ins_promedio_nota'])
                ? round((float) $datos['ins_promedio_nota'], 2)
                : 0.0,
            'asis_contabilizadas' => $entero('asis_contabilizadas'),
            'asis_con_efectiva' => $entero('asis_con_efectiva'),
            'asis_minutos_permanencia' => $entero('asis_minutos_permanencia'),
            'asis_presente' => $entero('asis_presente'),
            'asis_tardanza' => $entero('asis_tardanza'),
            'asis_justificado' => $entero('asis_justificado'),
            'asis_parcial' => $entero('asis_parcial'),
            'asis_falta' => $entero('asis_falta'),
            'asis_sin_salida' => $entero('asis_sin_salida'),
            'avisos_total' => $entero('avisos_total'),
            'avisos_destinatarios' => $entero('avisos_destinatarios'),
            'materiales_total' => $entero('materiales_total'),
            'usr_total' => $entero('usr_total'),
            'usr_verificados' => $entero('usr_verificados'),
            'usr_2fa_passkey' => $entero('usr_2fa_passkey'),
            'usr_superadmin' => $entero('usr_superadmin'),
            'usr_admin' => $entero('usr_admin'),
            'usr_docente' => $entero('usr_docente'),
            'usr_participante' => $entero('usr_participante'),
            'sol_pendientes' => $entero('sol_pendientes'),
            'sol_aprobadas' => $entero('sol_aprobadas'),
            'sol_rechazadas' => $entero('sol_rechazadas'),
        ];
    }

    /**
     * Calcula las 5 distribuciones analíticas en una sola consulta UNION ALL.
     *
     * @return array{
     *     unidades_organicas: list<array{clave: string, etiqueta: string, total: int, secundario: int, porcentaje: float}>,
     *     regimenes_laborales: list<array{clave: string, etiqueta: string, total: int, secundario: int, porcentaje: float}>,
     *     modalidades: list<array{clave: string, etiqueta: string, total: int, secundario: int, porcentaje: float}>,
     *     tipos_curso: list<array{clave: string, etiqueta: string, total: int, secundario: int, porcentaje: float}>,
     *     categorias_pdp: list<array{clave: string, etiqueta: string, total: int, secundario: int, porcentaje: float}>
     * }
     */
    private function consultarDistribuciones(Usuario $usuario, bool $esDocente): array
    {
        $cancelado = EstadoInscripcion::Cancelado->value;

        $unidadesQuery = DB::table('inscripciones')
            ->join('cursos', 'cursos.id', '=', 'inscripciones.curso_id')
            ->when($esDocente, fn (QueryBuilder $consulta) => $consulta->where('cursos.docente_id', $usuario->id))
            ->where('inscripciones.estado', '!=', $cancelado)
            ->whereNotNull('inscripciones.unidad_organica')
            ->whereRaw("TRIM(inscripciones.unidad_organica) != ''")
            ->selectRaw(
                "'unidades_organicas' as dimension,
                inscripciones.unidad_organica as clave,
                COUNT(*) as total,
                COALESCE(SUM(CASE WHEN inscripciones.codigo_certificado IS NOT NULL THEN 1 ELSE 0 END), 0) as secundario",
            )
            ->groupBy('inscripciones.unidad_organica');

        $regimenesQuery = DB::table('inscripciones')
            ->join('cursos', 'cursos.id', '=', 'inscripciones.curso_id')
            ->when($esDocente, fn (QueryBuilder $consulta) => $consulta->where('cursos.docente_id', $usuario->id))
            ->where('inscripciones.estado', '!=', $cancelado)
            ->whereNotNull('inscripciones.regimen_laboral')
            ->whereRaw("TRIM(inscripciones.regimen_laboral) != ''")
            ->selectRaw(
                "'regimenes_laborales' as dimension,
                inscripciones.regimen_laboral as clave,
                COUNT(*) as total,
                COALESCE(SUM(CASE WHEN inscripciones.codigo_certificado IS NOT NULL THEN 1 ELSE 0 END), 0) as secundario",
            )
            ->groupBy('inscripciones.regimen_laboral');

        $modalidadesQuery = DB::table('cursos')
            ->when($esDocente, fn (QueryBuilder $consulta) => $consulta->where('cursos.docente_id', $usuario->id))
            ->whereNotNull('cursos.modalidad')
            ->whereRaw("TRIM(cursos.modalidad) != ''")
            ->selectRaw(
                "'modalidades' as dimension,
                cursos.modalidad as clave,
                COUNT(*) as total,
                COALESCE(SUM(cursos.horas), 0) as secundario",
            )
            ->groupBy('cursos.modalidad');

        $tiposCursoQuery = DB::table('cursos')
            ->when($esDocente, fn (QueryBuilder $consulta) => $consulta->where('cursos.docente_id', $usuario->id))
            ->whereNotNull('cursos.tipo_curso')
            ->whereRaw("TRIM(cursos.tipo_curso) != ''")
            ->selectRaw(
                "'tipos_curso' as dimension,
                cursos.tipo_curso as clave,
                COUNT(*) as total,
                COALESCE(SUM(cursos.presupuesto_ejecutado), 0) as secundario",
            )
            ->groupBy('cursos.tipo_curso');

        $categoriasPdpQuery = DB::table('cursos')
            ->when($esDocente, fn (QueryBuilder $consulta) => $consulta->where('cursos.docente_id', $usuario->id))
            ->whereNotNull('cursos.categoria_pdp')
            ->whereRaw("TRIM(cursos.categoria_pdp) != ''")
            ->selectRaw(
                "'categorias_pdp' as dimension,
                cursos.categoria_pdp as clave,
                COUNT(*) as total,
                COALESCE(SUM(cursos.presupuesto_ejecutado), 0) as secundario",
            )
            ->groupBy('cursos.categoria_pdp');

        /** @var iterable<object{dimension: string, clave: string, total: int|numeric-string, secundario: float|int|numeric-string}> $filas */
        $filas = $unidadesQuery
            ->unionAll($regimenesQuery)
            ->unionAll($modalidadesQuery)
            ->unionAll($tiposCursoQuery)
            ->unionAll($categoriasPdpQuery)
            ->get();

        /** @var array<string, list<array{clave: string, total: int, secundario: int}>> $agrupadas */
        $agrupadas = [
            'unidades_organicas' => [],
            'regimenes_laborales' => [],
            'modalidades' => [],
            'tipos_curso' => [],
            'categorias_pdp' => [],
        ];

        foreach ($filas as $fila) {
            $dimension = (string) $fila->dimension;
            if (! isset($agrupadas[$dimension])) {
                continue;
            }

            $agrupadas[$dimension][] = [
                'clave' => (string) $fila->clave,
                'total' => (int) $fila->total,
                'secundario' => (int) round((float) $fila->secundario),
            ];
        }

        return [
            'unidades_organicas' => $this->formatearGrupoDistribucion(
                $agrupadas['unidades_organicas'],
                fn (string $clave): string => $this->etiquetaUnidadOrganica($clave),
            ),
            'regimenes_laborales' => $this->formatearGrupoDistribucion(
                $agrupadas['regimenes_laborales'],
                fn (string $clave): string => $this->etiquetaRegimenLaboral($clave),
            ),
            'modalidades' => $this->formatearGrupoDistribucion(
                $agrupadas['modalidades'],
                fn (string $clave): string => $this->etiquetaModalidad($clave),
            ),
            'tipos_curso' => $this->formatearGrupoDistribucion(
                $agrupadas['tipos_curso'],
                fn (string $clave): string => $this->etiquetaTipoCurso($clave),
            ),
            'categorias_pdp' => $this->formatearGrupoDistribucion(
                $agrupadas['categorias_pdp'],
                static fn (string $clave): string => $clave,
            ),
        ];
    }

    /**
     * Ordena por volumen descendente y calcula porcentajes relativos dentro de cada dimensión.
     *
     * @param  list<array{clave: string, total: int, secundario: int}>  $elementos
     * @param  callable(string): string  $resolvedorEtiqueta
     * @return list<array{clave: string, etiqueta: string, total: int, secundario: int, porcentaje: float}>
     */
    private function formatearGrupoDistribucion(array $elementos, callable $resolvedorEtiqueta): array
    {
        usort(
            $elementos,
            static function (array $izquierda, array $derecha): int {
                if ($derecha['total'] !== $izquierda['total']) {
                    return $derecha['total'] <=> $izquierda['total'];
                }
                if ($derecha['secundario'] !== $izquierda['secundario']) {
                    return $derecha['secundario'] <=> $izquierda['secundario'];
                }

                return strcmp($izquierda['clave'], $derecha['clave']);
            },
        );

        $sumaTotal = 0;
        foreach ($elementos as $elemento) {
            $sumaTotal += $elemento['total'];
        }

        $resultado = [];
        foreach ($elementos as $elemento) {
            $clave = $elemento['clave'];
            $total = $elemento['total'];

            $resultado[] = [
                'clave' => $clave,
                'etiqueta' => $resolvedorEtiqueta($clave),
                'total' => $total,
                'secundario' => $elemento['secundario'],
                'porcentaje' => $sumaTotal > 0 ? round(($total / $sumaTotal) * 100, 1) : 0.0,
            ];
        }

        return $resultado;
    }

    /**
     * Obtiene en una sola consulta UNION ALL las últimas 6 inscripciones activas y los últimos 6 certificados emitidos.
     *
     * @return array{
     *     inscripciones_recientes: list<array{
     *         id: int,
     *         tipo_evento: string,
     *         participante: string,
     *         dni: string,
     *         unidad_organica: string|null,
     *         regimen_laboral: string|null,
     *         estado: string,
     *         nota_final: float|null,
     *         codigo_certificado: string|null,
     *         curso_id: int,
     *         curso_codigo: string,
     *         curso_titulo: string,
     *         fecha_evento: string|null
     *     }>,
     *     certificados_recientes: list<array{
     *         id: int,
     *         tipo_evento: string,
     *         participante: string,
     *         dni: string,
     *         unidad_organica: string|null,
     *         regimen_laboral: string|null,
     *         estado: string,
     *         nota_final: float|null,
     *         codigo_certificado: string|null,
     *         curso_id: int,
     *         curso_codigo: string,
     *         curso_titulo: string,
     *         fecha_evento: string|null
     *     }>
     * }
     */
    private function consultarActividadReciente(Usuario $usuario, bool $esDocente): array
    {
        $cancelado = EstadoInscripcion::Cancelado->value;

        $subInscripciones = DB::table('inscripciones')
            ->join('cursos', 'cursos.id', '=', 'inscripciones.curso_id')
            ->when($esDocente, fn (QueryBuilder $consulta) => $consulta->where('cursos.docente_id', $usuario->id))
            ->where('inscripciones.estado', '!=', $cancelado)
            ->selectRaw(
                "'inscripcion' as tipo_evento,
                inscripciones.id,
                inscripciones.nombres,
                inscripciones.paterno,
                inscripciones.materno,
                inscripciones.dni,
                inscripciones.unidad_organica,
                inscripciones.regimen_laboral,
                inscripciones.estado,
                inscripciones.nota_final,
                inscripciones.codigo_certificado,
                cursos.id as curso_id,
                cursos.codigo as curso_codigo,
                cursos.titulo as curso_titulo,
                inscripciones.created_at as fecha_evento",
            )
            ->orderByDesc('inscripciones.id')
            ->limit(6);

        $subCertificados = DB::table('inscripciones')
            ->join('cursos', 'cursos.id', '=', 'inscripciones.curso_id')
            ->when($esDocente, fn (QueryBuilder $consulta) => $consulta->where('cursos.docente_id', $usuario->id))
            ->where('inscripciones.estado', '!=', $cancelado)
            ->whereNotNull('inscripciones.codigo_certificado')
            ->selectRaw(
                "'certificado' as tipo_evento,
                inscripciones.id,
                inscripciones.nombres,
                inscripciones.paterno,
                inscripciones.materno,
                inscripciones.dni,
                inscripciones.unidad_organica,
                inscripciones.regimen_laboral,
                inscripciones.estado,
                inscripciones.nota_final,
                inscripciones.codigo_certificado,
                cursos.id as curso_id,
                cursos.codigo as curso_codigo,
                cursos.titulo as curso_titulo,
                COALESCE(inscripciones.certificado_emitido_en, inscripciones.updated_at, inscripciones.created_at) as fecha_evento",
            )
            ->orderByDesc('inscripciones.certificado_emitido_en')
            ->orderByDesc('inscripciones.id')
            ->limit(6);

        /** @var iterable<object{
         *     tipo_evento: string,
         *     id: int|numeric-string,
         *     nombres: string,
         *     paterno: string,
         *     materno: string|null,
         *     dni: string,
         *     unidad_organica: string|null,
         *     regimen_laboral: string|null,
         *     estado: string,
         *     nota_final: float|int|numeric-string|null,
         *     codigo_certificado: string|null,
         *     curso_id: int|numeric-string,
         *     curso_codigo: string,
         *     curso_titulo: string,
         *     fecha_evento: string|null
         * }> $eventos */
        $eventos = DB::query()
            ->fromSub($subInscripciones, 'ins_rec')
            ->unionAll(
                DB::query()->fromSub($subCertificados, 'cert_rec'),
            )
            ->get();

        $inscripcionesRecientes = [];
        $certificadosRecientes = [];

        foreach ($eventos as $evento) {
            $item = [
                'id' => (int) $evento->id,
                'tipo_evento' => (string) $evento->tipo_evento,
                'participante' => $this->construirNombreCompleto(
                    (string) $evento->nombres,
                    (string) $evento->paterno,
                    $evento->materno !== null ? (string) $evento->materno : null,
                ),
                'dni' => (string) $evento->dni,
                'unidad_organica' => $evento->unidad_organica !== null ? (string) $evento->unidad_organica : null,
                'regimen_laboral' => $evento->regimen_laboral !== null ? (string) $evento->regimen_laboral : null,
                'estado' => (string) $evento->estado,
                'nota_final' => $evento->nota_final !== null ? round((float) $evento->nota_final, 2) : null,
                'codigo_certificado' => $evento->codigo_certificado !== null ? (string) $evento->codigo_certificado : null,
                'curso_id' => (int) $evento->curso_id,
                'curso_codigo' => (string) $evento->curso_codigo,
                'curso_titulo' => (string) $evento->curso_titulo,
                'fecha_evento' => $evento->fecha_evento !== null
                    ? Carbon::parse((string) $evento->fecha_evento)->toISOString()
                    : null,
            ];

            if ($item['tipo_evento'] === 'certificado') {
                $certificadosRecientes[] = $item;
            } else {
                $inscripcionesRecientes[] = $item;
            }
        }

        return [
            'inscripciones_recientes' => $inscripcionesRecientes,
            'certificados_recientes' => $certificadosRecientes,
        ];
    }

    /**
     * Construye la sección de gobernanza institucional aislando estrictamente solicitudes_rol al SuperAdmin.
     *
     * @param  array{
     *     usr_total: int,
     *     usr_verificados: int,
     *     usr_2fa_passkey: int,
     *     usr_superadmin: int,
     *     usr_admin: int,
     *     usr_docente: int,
     *     usr_participante: int,
     *     sol_pendientes: int,
     *     sol_aprobadas: int,
     *     sol_rechazadas: int,
     *     ...
     * }  $kpis
     * @return array{
     *     es_superadmin: bool,
     *     usuarios: array{
     *         total: int,
     *         verificados: int,
     *         sin_verificar: int,
     *         tasa_verificacion: float,
     *         con_2fa_o_passkey: int,
     *         por_rol: array{superadmin: int, admin: int, docente: int, participante: int}
     *     },
     *     solicitudes_rol: array{
     *         pendientes: int,
     *         aprobadas: int,
     *         rechazadas: int,
     *         recientes_pendientes: list<array{
     *             id: int,
     *             usuario_id: int,
     *             solicitante_nombre: string,
     *             solicitante_dni: string|null,
     *             solicitante_correo: string,
     *             solicitante_unidad: string|null,
     *             rol_actual: string,
     *             rol_solicitado: string,
     *             motivo: string,
     *             referencia: string|null,
     *             created_at: string|null
     *         }>
     *     }|null
     * }
     */
    private function construirGobernanzaSistema(array $kpis, bool $esSuperAdmin): array
    {
        $totalUsuarios = $kpis['usr_total'];
        $verificados = $kpis['usr_verificados'];
        $con2faOPasskey = $kpis['usr_2fa_passkey'];

        $solicitudesRol = null;

        if ($esSuperAdmin) {
            $pendientes = $kpis['sol_pendientes'];
            $aprobadas = $kpis['sol_aprobadas'];
            $rechazadas = $kpis['sol_rechazadas'];
            $recientesPendientes = [];

            if ($pendientes > 0) {
                /** @var iterable<object{
                 *     id: int|numeric-string,
                 *     usuario_id: int|numeric-string,
                 *     rol_actual: string,
                 *     rol_solicitado: string,
                 *     motivo: string,
                 *     referencia: string|null,
                 *     created_at: string|null,
                 *     solicitante_name: string,
                 *     solicitante_paterno: string|null,
                 *     solicitante_materno: string|null,
                 *     solicitante_dni: string|null,
                 *     solicitante_correo: string,
                 *     solicitante_unidad: string|null
                 * }> $filasPendientes */
                $filasPendientes = DB::table('solicitudes_rol')
                    ->join('users', 'users.id', '=', 'solicitudes_rol.usuario_id')
                    ->where('solicitudes_rol.estado', SolicitudRol::ESTADO_PENDIENTE)
                    ->select([
                        'solicitudes_rol.id',
                        'solicitudes_rol.usuario_id',
                        'solicitudes_rol.rol_actual',
                        'solicitudes_rol.rol_solicitado',
                        'solicitudes_rol.motivo',
                        'solicitudes_rol.referencia',
                        'solicitudes_rol.created_at',
                        'users.name as solicitante_name',
                        'users.paterno as solicitante_paterno',
                        'users.materno as solicitante_materno',
                        'users.dni as solicitante_dni',
                        'users.email as solicitante_correo',
                        'users.unidad_organica as solicitante_unidad',
                    ])
                    ->orderByDesc('solicitudes_rol.id')
                    ->limit(8)
                    ->get();

                foreach ($filasPendientes as $fila) {
                    $recientesPendientes[] = [
                        'id' => (int) $fila->id,
                        'usuario_id' => (int) $fila->usuario_id,
                        'solicitante_nombre' => $this->construirNombreCompleto(
                            (string) $fila->solicitante_name,
                            $fila->solicitante_paterno !== null ? (string) $fila->solicitante_paterno : null,
                            $fila->solicitante_materno !== null ? (string) $fila->solicitante_materno : null,
                        ),
                        'solicitante_dni' => $fila->solicitante_dni !== null ? (string) $fila->solicitante_dni : null,
                        'solicitante_correo' => (string) $fila->solicitante_correo,
                        'solicitante_unidad' => $fila->solicitante_unidad !== null ? (string) $fila->solicitante_unidad : null,
                        'rol_actual' => (string) $fila->rol_actual,
                        'rol_solicitado' => (string) $fila->rol_solicitado,
                        'motivo' => (string) $fila->motivo,
                        'referencia' => $fila->referencia !== null ? (string) $fila->referencia : null,
                        'created_at' => $fila->created_at !== null
                            ? Carbon::parse((string) $fila->created_at)->toISOString()
                            : null,
                    ];
                }
            }

            $solicitudesRol = [
                'pendientes' => $pendientes,
                'aprobadas' => $aprobadas,
                'rechazadas' => $rechazadas,
                'recientes_pendientes' => $recientesPendientes,
            ];
        }

        return [
            'es_superadmin' => $esSuperAdmin,
            'usuarios' => [
                'total' => $totalUsuarios,
                'verificados' => $verificados,
                'sin_verificar' => max(0, $totalUsuarios - $verificados),
                'tasa_verificacion' => $totalUsuarios > 0 ? round(($verificados / $totalUsuarios) * 100, 1) : 0.0,
                'con_2fa_o_passkey' => $con2faOPasskey,
                'por_rol' => [
                    'superadmin' => $kpis['usr_superadmin'],
                    'admin' => $kpis['usr_admin'],
                    'docente' => $kpis['usr_docente'],
                    'participante' => $kpis['usr_participante'],
                ],
            ],
            'solicitudes_rol' => $solicitudesRol,
        ];
    }

    private function construirNombreCompleto(string $nombres, ?string $paterno, ?string $materno): string
    {
        $partes = array_filter([
            trim($nombres),
            $paterno !== null ? trim($paterno) : '',
            $materno !== null ? trim($materno) : '',
        ], static fn (string $parte): bool => $parte !== '');

        return $partes !== [] ? implode(' ', $partes) : trim($nombres);
    }

    private function etiquetaUnidadOrganica(string $clave): string
    {
        $unidad = UnidadMunicipal::tryFrom($clave);

        return $unidad !== null ? $unidad->etiqueta() : $clave;
    }

    private function etiquetaRegimenLaboral(string $clave): string
    {
        return match (mb_strtolower(trim($clave))) {
            'cas', 'd.l. 1057', 'dl 1057' => 'CAS (D.L. 1057)',
            '276', 'd.l. 276', 'dl 276' => 'Carrera Administrativa (D.L. 276)',
            '728', 'd.l. 728', 'dl 728' => 'Actividad Privada (D.L. 728)',
            '30057', 'ley 30057', 'servir' => 'Servicio Civil (Ley 30057)',
            'locacion', 'locación', 'locador' => 'Locación de Servicios',
            'practicante', 'practicas', 'prácticas' => 'Prácticas Pre/Profesionales',
            'externo' => 'Participante Externo',
            default => $clave,
        };
    }

    private function etiquetaModalidad(string $clave): string
    {
        return match (mb_strtolower(trim($clave))) {
            'presencial' => 'Presencial',
            'virtual' => 'Virtual',
            'hibrido', 'híbrido' => 'Híbrido / Semipresencial',
            default => ucfirst($clave),
        };
    }

    private function etiquetaTipoCurso(string $clave): string
    {
        return match (mb_strtolower(trim($clave))) {
            'interno' => 'Capacitación Interna',
            'externo' => 'Capacitación Externa',
            default => ucfirst($clave),
        };
    }
}

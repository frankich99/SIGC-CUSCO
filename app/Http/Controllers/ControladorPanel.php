<?php

namespace App\Http\Controllers;

use App\Enums\EstadoAsistencia;
use App\Enums\EstadoCurso;
use App\Enums\EstadoInscripcion;
use App\Models\Curso;
use App\Models\Inscripcion;
use App\Models\RegistroAsistencia;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ControladorPanel extends Controller
{
    /**
     * Panel institucional principal con métricas PDP, estadísticas, cursos dictados e inscripciones propias.
     */
    public function __invoke(Request $solicitud): Response
    {
        /** @var Usuario $usuario */
        $usuario = $solicitud->user();

        $esAdmin = $usuario->esAdmin();
        $esDocente = $usuario->esDocente();
        $esGestorODocente = $esAdmin || $esDocente;

        $cursosDictados = [];

        if ($esGestorODocente) {
            $consultaCursos = Curso::with('docente:id,name,paterno,materno')
                ->withCount(['inscripciones' => fn ($consulta) => $consulta->where('estado', '!=', EstadoInscripcion::Cancelado->value)]);

            if ($esDocente) {
                $consultaCursos->where('docente_id', $usuario->id);
            }

            $cursosDictados = $consultaCursos->latest('id')->take(6)->get();
        }

        $inscripcionesParticipante = Inscripcion::with(['curso.docente:id,name,paterno,materno'])
            ->withCount([
                'registrosAsistencia as asistencias_contabilizadas_count' => fn ($consulta) => $consulta
                    ->whereIn('estado', EstadoAsistencia::valoresContabilizados()),
            ])
            ->where('usuario_id', $usuario->id)
            ->where('estado', '!=', EstadoInscripcion::Cancelado->value)
            ->latest('id')
            ->get()
            ->each(function (Inscripcion $inscripcion): void {
                $conteo = $inscripcion->getAttribute('asistencias_contabilizadas_count');
                $inscripcion->sesiones_asistidas = is_numeric($conteo) ? (int) $conteo : 0;
                $inscripcion->makeHidden('asistencias_contabilizadas_count');
            });

        $cursosAbiertos = Curso::with('docente:id,name,paterno,materno')
            ->withCount(['inscripciones' => fn ($consulta) => $consulta->where('estado', '!=', EstadoInscripcion::Cancelado->value)])
            ->where('estado', EstadoCurso::Abierto->value)
            ->latest('id')
            ->take(6)
            ->get();

        $metricasPdp = null;
        $metricasReporte = null;
        $totalCursosGlobal = 0;
        $cursosAbiertosGlobal = 0;
        $cantidadDictados = 0;

        if ($esGestorODocente) {
            $consultaAlcanceCursos = Curso::query()
                ->when($esDocente, fn ($consulta) => $consulta->where('docente_id', $usuario->id));

            /** @var object{total: int|numeric-string|null, pdp_total: int|numeric-string|null, pdp_concluidos: int|numeric-string|null, presupuesto_asignado: float|int|numeric-string|null, presupuesto_ejecutado: float|int|numeric-string|null, horas_totales: int|numeric-string|null, abiertos: int|numeric-string|null, en_curso: int|numeric-string|null, concluidos: int|numeric-string|null, cancelados: int|numeric-string|null}|null $resumenCursos */
            $resumenCursos = (clone $consultaAlcanceCursos)
                ->toBase()
                ->selectRaw(
                    'COUNT(*) as total,
                    COALESCE(SUM(CASE WHEN codigo_pdp IS NOT NULL THEN 1 ELSE 0 END), 0) as pdp_total,
                    COALESCE(SUM(CASE WHEN codigo_pdp IS NOT NULL AND estado = ? THEN 1 ELSE 0 END), 0) as pdp_concluidos,
                    COALESCE(SUM(presupuesto_asignado), 0) as presupuesto_asignado,
                    COALESCE(SUM(presupuesto_ejecutado), 0) as presupuesto_ejecutado,
                    COALESCE(SUM(horas), 0) as horas_totales,
                    COALESCE(SUM(CASE WHEN estado = ? THEN 1 ELSE 0 END), 0) as abiertos,
                    COALESCE(SUM(CASE WHEN estado = ? THEN 1 ELSE 0 END), 0) as en_curso,
                    COALESCE(SUM(CASE WHEN estado = ? THEN 1 ELSE 0 END), 0) as concluidos,
                    COALESCE(SUM(CASE WHEN estado = ? THEN 1 ELSE 0 END), 0) as cancelados',
                    [
                        EstadoCurso::Concluido->value,
                        EstadoCurso::Abierto->value,
                        EstadoCurso::EnCurso->value,
                        EstadoCurso::Concluido->value,
                        EstadoCurso::Cancelado->value,
                    ],
                )
                ->first();

            $totalCursosAlcance = $resumenCursos !== null ? (int) $resumenCursos->total : 0;
            $cursosAbiertosAlcance = $resumenCursos !== null ? (int) $resumenCursos->abiertos : 0;
            $pdpTotal = $resumenCursos !== null ? (int) $resumenCursos->pdp_total : 0;
            $pdpConcluidos = $resumenCursos !== null ? (int) $resumenCursos->pdp_concluidos : 0;
            $tasaEjecucionPdp = $pdpTotal > 0 ? round(($pdpConcluidos / $pdpTotal) * 100, 1) : 0.0;

            if ($esAdmin) {
                $totalCursosGlobal = $totalCursosAlcance;
                $cursosAbiertosGlobal = $cursosAbiertosAlcance;
                $cantidadDictados = $totalCursosAlcance;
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
                $cantidadDictados = $totalCursosAlcance;
            }

            $desgloseUnidades = Inscripcion::query()
                ->join('cursos', 'cursos.id', '=', 'inscripciones.curso_id')
                ->when($esDocente, fn ($consulta) => $consulta->where('cursos.docente_id', $usuario->id))
                ->whereNotNull('inscripciones.unidad_organica')
                ->where('inscripciones.estado', '!=', EstadoInscripcion::Cancelado->value)
                ->toBase()
                ->selectRaw('inscripciones.unidad_organica as unidad_organica, count(*) as total')
                ->groupBy('inscripciones.unidad_organica')
                ->orderByDesc('total')
                ->take(6)
                ->get();

            $metricasPdp = [
                'pdp_total' => $pdpTotal,
                'pdp_concluidos' => $pdpConcluidos,
                'tasa_ejecucion_pdp' => $tasaEjecucionPdp,
                'presupuesto_asignado' => $resumenCursos !== null ? (float) $resumenCursos->presupuesto_asignado : 0.0,
                'presupuesto_ejecutado' => $resumenCursos !== null ? (float) $resumenCursos->presupuesto_ejecutado : 0.0,
                'horas_totales_formacion' => $resumenCursos !== null ? (int) $resumenCursos->horas_totales : 0,
                'desglose_unidades' => $desgloseUnidades,
                'desglose_modalidad' => (clone $consultaAlcanceCursos)
                    ->toBase()
                    ->selectRaw('modalidad, count(*) as total')
                    ->groupBy('modalidad')
                    ->get(),
            ];

            /** @var object{total_activas: int|numeric-string|null, participantes_unicos: int|numeric-string|null, aprobados: int|numeric-string|null, reprobados: int|numeric-string|null, certificados: int|numeric-string|null, total_posible: int|numeric-string|null}|null $resumenInscripciones */
            $resumenInscripciones = Inscripcion::query()
                ->join('cursos', 'cursos.id', '=', 'inscripciones.curso_id')
                ->when($esDocente, fn ($consulta) => $consulta->where('cursos.docente_id', $usuario->id))
                ->where('inscripciones.estado', '!=', EstadoInscripcion::Cancelado->value)
                ->toBase()
                ->selectRaw(
                    'COUNT(*) as total_activas,
                    COUNT(DISTINCT inscripciones.dni) as participantes_unicos,
                    COALESCE(SUM(CASE WHEN inscripciones.estado = ? THEN 1 ELSE 0 END), 0) as aprobados,
                    COALESCE(SUM(CASE WHEN inscripciones.estado = ? THEN 1 ELSE 0 END), 0) as reprobados,
                    COALESCE(SUM(CASE WHEN inscripciones.codigo_certificado IS NOT NULL THEN 1 ELSE 0 END), 0) as certificados,
                    COALESCE(SUM(CASE WHEN cursos.total_sesiones > 0 THEN cursos.total_sesiones ELSE 4 END), 0) as total_posible',
                    [
                        EstadoInscripcion::Aprobado->value,
                        EstadoInscripcion::Reprobado->value,
                    ],
                )
                ->first();

            $totalParticipantes = $resumenInscripciones !== null ? (int) $resumenInscripciones->total_activas : 0;
            $participantesUnicos = $resumenInscripciones !== null ? (int) $resumenInscripciones->participantes_unicos : 0;
            $cantidadAprobados = $resumenInscripciones !== null ? (int) $resumenInscripciones->aprobados : 0;
            $cantidadReprobados = $resumenInscripciones !== null ? (int) $resumenInscripciones->reprobados : 0;
            $cantidadEvaluados = $cantidadAprobados + $cantidadReprobados;
            $tasaAprobacion = $cantidadEvaluados > 0 ? round(($cantidadAprobados / $cantidadEvaluados) * 100, 1) : 0.0;
            $certificadosEmitidos = $resumenInscripciones !== null ? (int) $resumenInscripciones->certificados : 0;
            $totalSesionesPosibles = $resumenInscripciones !== null ? (int) $resumenInscripciones->total_posible : 0;

            $asistenciasContabilizadas = RegistroAsistencia::query()
                ->join('inscripciones', 'inscripciones.id', '=', 'registros_asistencia.inscripcion_id')
                ->when(
                    $esDocente,
                    fn ($consulta) => $consulta->join('cursos', 'cursos.id', '=', 'registros_asistencia.curso_id')
                        ->where('cursos.docente_id', $usuario->id),
                )
                ->whereIn('registros_asistencia.estado', EstadoAsistencia::valoresContabilizados())
                ->where('inscripciones.estado', '!=', EstadoInscripcion::Cancelado->value)
                ->count();

            $tasaAsistenciaPromedio = $totalSesionesPosibles > 0
                ? min(100.0, round(($asistenciasContabilizadas / $totalSesionesPosibles) * 100, 1))
                : 0.0;

            $metricasReporte = [
                'total_participantes' => $totalParticipantes,
                'participantes_unicos' => $participantesUnicos,
                'cantidad_aprobados' => $cantidadAprobados,
                'cantidad_reprobados' => $cantidadReprobados,
                'cantidad_en_progreso' => max(0, $totalParticipantes - $cantidadEvaluados),
                'tasa_aprobacion' => $tasaAprobacion,
                'certificados_emitidos' => $certificadosEmitidos,
                'asistencias_contabilizadas' => $asistenciasContabilizadas,
                'tasa_asistencia_promedio' => $tasaAsistenciaPromedio,
                'cursos_por_estado' => [
                    'abierto' => $cursosAbiertosAlcance,
                    'en_curso' => $resumenCursos !== null ? (int) $resumenCursos->en_curso : 0,
                    'concluido' => $resumenCursos !== null ? (int) $resumenCursos->concluidos : 0,
                    'cancelado' => $resumenCursos !== null ? (int) $resumenCursos->cancelados : 0,
                ],
            ];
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
        ]);
    }
}

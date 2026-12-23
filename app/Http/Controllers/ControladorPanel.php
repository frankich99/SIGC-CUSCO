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

        $cursosDictados = [];

        if ($usuario->esAdmin() || $usuario->esDocente()) {
            $consultaCursos = Curso::with('docente:id,name,paterno,materno')
                ->withCount(['inscripciones' => fn ($consulta) => $consulta->where('estado', '!=', EstadoInscripcion::Cancelado->value)]);

            if ($usuario->esDocente()) {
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

        $esGestorODocente = $usuario->esAdmin() || $usuario->esDocente();
        $metricasPdp = null;
        $metricasReporte = null;

        if ($esGestorODocente) {
            $consultaAlcanceCursos = Curso::query()
                ->when($usuario->esDocente(), fn ($consulta) => $consulta->where('docente_id', $usuario->id));

            $idsCursosAlcance = (clone $consultaAlcanceCursos)->pluck('id');

            $pdpTotal = (clone $consultaAlcanceCursos)->whereNotNull('codigo_pdp')->count();
            $pdpConcluidos = (clone $consultaAlcanceCursos)->whereNotNull('codigo_pdp')
                ->where('estado', EstadoCurso::Concluido->value)
                ->count();
            $tasaEjecucionPdp = $pdpTotal > 0 ? round(($pdpConcluidos / $pdpTotal) * 100, 1) : 0.0;

            $metricasPdp = [
                'pdp_total' => $pdpTotal,
                'pdp_concluidos' => $pdpConcluidos,
                'tasa_ejecucion_pdp' => $tasaEjecucionPdp,
                'presupuesto_asignado' => (float) (clone $consultaAlcanceCursos)->sum('presupuesto_asignado'),
                'presupuesto_ejecutado' => (float) (clone $consultaAlcanceCursos)->sum('presupuesto_ejecutado'),
                'horas_totales_formacion' => (int) (clone $consultaAlcanceCursos)->sum('horas'),
                'desglose_unidades' => Inscripcion::whereIn('curso_id', $idsCursosAlcance)
                    ->whereNotNull('unidad_organica')
                    ->where('estado', '!=', EstadoInscripcion::Cancelado->value)
                    ->toBase()
                    ->selectRaw('unidad_organica, count(*) as total')
                    ->groupBy('unidad_organica')
                    ->orderByDesc('total')
                    ->take(6)
                    ->get(),
                'desglose_modalidad' => (clone $consultaAlcanceCursos)
                    ->toBase()
                    ->selectRaw('modalidad, count(*) as total')
                    ->groupBy('modalidad')
                    ->get(),
            ];

            $consultaInscripcionesActivas = Inscripcion::query()
                ->whereIn('curso_id', $idsCursosAlcance)
                ->where('estado', '!=', EstadoInscripcion::Cancelado->value);

            $totalParticipantes = (clone $consultaInscripcionesActivas)->count();
            $participantesUnicos = (clone $consultaInscripcionesActivas)->distinct('dni')->count('dni');
            $cantidadAprobados = (clone $consultaInscripcionesActivas)->where('estado', EstadoInscripcion::Aprobado->value)->count();
            $cantidadReprobados = (clone $consultaInscripcionesActivas)->where('estado', EstadoInscripcion::Reprobado->value)->count();
            $cantidadEvaluados = $cantidadAprobados + $cantidadReprobados;
            $tasaAprobacion = $cantidadEvaluados > 0 ? round(($cantidadAprobados / $cantidadEvaluados) * 100, 1) : 0.0;
            $certificadosEmitidos = (clone $consultaInscripcionesActivas)->whereNotNull('codigo_certificado')->count();

            $totalSesionesPosibles = (int) Inscripcion::query()
                ->join('cursos', 'cursos.id', '=', 'inscripciones.curso_id')
                ->whereIn('inscripciones.curso_id', $idsCursosAlcance)
                ->where('inscripciones.estado', '!=', EstadoInscripcion::Cancelado->value)
                ->selectRaw('COALESCE(SUM(CASE WHEN cursos.total_sesiones > 0 THEN cursos.total_sesiones ELSE 4 END), 0) as total_posible')
                ->value('total_posible');

            $asistenciasContabilizadas = RegistroAsistencia::query()
                ->whereIn('curso_id', $idsCursosAlcance)
                ->whereIn('estado', EstadoAsistencia::valoresContabilizados())
                ->whereHas('inscripcion', fn ($consulta) => $consulta->where('estado', '!=', EstadoInscripcion::Cancelado->value))
                ->count();

            $tasaAsistenciaPromedio = $totalSesionesPosibles > 0
                ? min(100.0, round(($asistenciasContabilizadas / $totalSesionesPosibles) * 100, 1))
                : 0.0;

            $conteoPorEstado = (clone $consultaAlcanceCursos)
                ->toBase()
                ->selectRaw('estado, count(*) as total')
                ->groupBy('estado')
                ->pluck('total', 'estado');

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
                    'abierto' => (int) ($conteoPorEstado[EstadoCurso::Abierto->value] ?? 0),
                    'en_curso' => (int) ($conteoPorEstado[EstadoCurso::EnCurso->value] ?? 0),
                    'concluido' => (int) ($conteoPorEstado[EstadoCurso::Concluido->value] ?? 0),
                    'cancelado' => (int) ($conteoPorEstado[EstadoCurso::Cancelado->value] ?? 0),
                ],
            ];
        }

        return Inertia::render('Panel', [
            'metricas' => [
                'total_cursos' => Curso::count(),
                'cursos_abiertos' => Curso::where('estado', EstadoCurso::Abierto->value)->count(),
                'cantidad_dictados' => match (true) {
                    $usuario->esAdmin() => Curso::count(),
                    $usuario->esDocente() => Curso::where('docente_id', $usuario->id)->count(),
                    default => 0,
                },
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

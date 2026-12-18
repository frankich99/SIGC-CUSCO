<?php

namespace App\Http\Controllers;

use App\Enums\EstadoCurso;
use App\Enums\EstadoInscripcion;
use App\Http\Requests\FiltrarHorariosRequest;
use App\Models\Curso;
use App\Services\ServicioHorarioCurso;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class ControladorHorarioCurso extends Controller
{
    /**
     * Muestra la vista pública de consulta de horarios y cronogramas de capacitación.
     */
    public function indice(FiltrarHorariosRequest $solicitud, ServicioHorarioCurso $servicioHorario): Response
    {
        ['horarios' => $horarios, 'filtros' => $filtros] = $this->resolverHorariosFiltrados($solicitud, $servicioHorario);

        $modalidades = [
            ['valor' => 'presencial', 'etiqueta' => 'Presencial'],
            ['valor' => 'virtual', 'etiqueta' => 'Virtual'],
            ['valor' => 'hibrido', 'etiqueta' => 'Híbrido'],
        ];

        return Inertia::render('horarios/Indice', [
            'horarios' => $horarios,
            'filtros' => $filtros,
            'estados' => EstadoCurso::opciones(),
            'modalidades' => $modalidades,
        ]);
    }

    /**
     * Endpoint JSON para consulta y filtrado de horarios de capacitaciones.
     */
    public function api(FiltrarHorariosRequest $solicitud, ServicioHorarioCurso $servicioHorario): JsonResponse
    {
        ['horarios' => $horarios, 'filtros' => $filtros] = $this->resolverHorariosFiltrados($solicitud, $servicioHorario);

        return response()->json([
            'exito' => true,
            'total' => count($horarios),
            'filtros' => $filtros,
            'horarios' => $horarios,
        ]);
    }

    /**
     * @return array{
     *     horarios: list<array<string, mixed>>,
     *     filtros: array{busqueda: string, modalidad: string, estado: string, fecha: string}
     * }
     */
    private function resolverHorariosFiltrados(FiltrarHorariosRequest $solicitud, ServicioHorarioCurso $servicioHorario): array
    {
        $datosValidados = $solicitud->validated();

        $filtros = [
            'busqueda' => (string) ($datosValidados['busqueda'] ?? ''),
            'modalidad' => (string) ($datosValidados['modalidad'] ?? 'todos'),
            'estado' => (string) ($datosValidados['estado'] ?? 'todos'),
            'fecha' => (string) ($datosValidados['fecha'] ?? ''),
        ];

        $cursos = Curso::query()
            ->with(['docente:id,name,paterno,materno'])
            ->withCount(['inscripciones' => fn ($consulta) => $consulta->where('estado', '!=', EstadoInscripcion::Cancelado->value)])
            ->when($filtros['modalidad'] !== 'todos' && $filtros['modalidad'] !== 'all', function ($consulta) use ($filtros): void {
                $consulta->where('modalidad', $filtros['modalidad']);
            })
            ->when($filtros['estado'] !== 'todos' && $filtros['estado'] !== 'all', function ($consulta) use ($filtros): void {
                $consulta->where('estado', $filtros['estado']);
            })
            ->when($filtros['fecha'] !== '', function ($consulta) use ($filtros): void {
                $consulta->whereDate('fecha_inicio', '<=', $filtros['fecha'])
                    ->whereDate('fecha_fin', '>=', $filtros['fecha']);
            })
            ->get();

        return [
            'horarios' => $servicioHorario->consultarHorarios($cursos, $filtros),
            'filtros' => $filtros,
        ];
    }
}

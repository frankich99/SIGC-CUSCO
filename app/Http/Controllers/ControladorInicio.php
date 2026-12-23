<?php

namespace App\Http\Controllers;

use App\Enums\EstadoCurso;
use App\Enums\EstadoInscripcion;
use App\Models\Curso;
use App\Models\Inscripcion;
use Inertia\Inertia;
use Inertia\Response;

class ControladorInicio extends Controller
{
    /**
     * Portada pública con catálogo priorizado de capacitaciones y estadísticas generales.
     */
    public function __invoke(): Response
    {
        $cursos = Curso::with('docente:id,name,paterno,materno')
            ->withCount(['inscripciones' => function ($consulta): void {
                $consulta->where('estado', '!=', EstadoInscripcion::Cancelado->value);
            }])
            ->orderByRaw("CASE estado
                WHEN 'abierto' THEN 1
                WHEN 'en_curso' THEN 2
                WHEN 'concluido' THEN 3
                ELSE 4 END")
            ->latest('id')
            ->get();

        $estadisticas = [
            'total_cursos' => $cursos->count(),
            'cursos_abiertos' => $cursos->filter(
                fn (Curso $curso): bool => $curso->estado === EstadoCurso::Abierto || $curso->estado === EstadoCurso::Abierto->value,
            )->count(),
            'total_inscritos' => Inscripcion::where('estado', '!=', EstadoInscripcion::Cancelado->value)->count(),
        ];

        return Inertia::render('Bienvenida', [
            'cursos' => $cursos,
            'estadisticas' => $estadisticas,
        ]);
    }
}

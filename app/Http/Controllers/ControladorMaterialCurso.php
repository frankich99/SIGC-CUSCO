<?php

namespace App\Http\Controllers;

use App\Http\Requests\GuardarMaterialCursoRequest;
use App\Models\Curso;
use App\Models\MaterialCurso;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ControladorMaterialCurso extends Controller
{
    /**
     * Agrega un material didáctico o enlace de grabación a la capacitación.
     */
    public function guardar(GuardarMaterialCursoRequest $solicitud, Curso $curso): RedirectResponse
    {
        $curso->materiales()->create($solicitud->validated());

        return back()->with('success', 'Material o recurso agregado exitosamente.');
    }

    /**
     * Elimina un material didáctico del curso.
     */
    public function eliminar(Curso $curso, MaterialCurso $material): RedirectResponse
    {
        Gate::authorize('gestionarAcademico', $curso);

        if ($material->curso_id !== $curso->id) {
            abort(404);
        }

        $material->delete();

        return back()->with('success', 'Material eliminado correctamente.');
    }
}

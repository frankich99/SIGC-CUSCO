<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCourseMaterialRequest;
use App\Models\Course;
use App\Models\CourseMaterial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class CourseMaterialController extends Controller
{
    /**
     * Agregar material de capacitación o enlace de video/grabación.
     */
    public function store(StoreCourseMaterialRequest $request, Course $course): RedirectResponse
    {
        $course->materials()->create($request->validated());

        return back()->with('success', 'Recurso / material agregado exitosamente.');
    }

    /**
     * Eliminar material didáctico del curso.
     */
    public function destroy(Course $course, CourseMaterial $material): RedirectResponse
    {
        Gate::authorize('manageAcademic', $course);

        if ($material->course_id !== $course->id) {
            abort(404);
        }

        $material->delete();

        return back()->with('success', 'Material eliminado correctamente.');
    }
}

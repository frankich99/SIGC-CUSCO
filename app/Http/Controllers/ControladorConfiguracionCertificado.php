<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActualizarConfiguracionCertificadoRequest;
use App\Models\Curso;
use App\Models\Inscripcion;
use App\Services\ServicioCertificado;
use App\Services\ServicioConfiguracionCertificado;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ControladorConfiguracionCertificado extends Controller
{
    public function __construct(
        private readonly ServicioConfiguracionCertificado $servicioConfiguracion,
    ) {}

    /**
     * Guarda o actualiza la configuración visual de la plantilla de certificados del curso.
     */
    public function actualizar(ActualizarConfiguracionCertificadoRequest $solicitud, Curso $curso): RedirectResponse
    {
        $this->servicioConfiguracion->guardarConfiguracion(
            $curso,
            $solicitud->validated(),
            [
                'imagen_logo' => $solicitud->file('imagen_logo'),
                'imagen_fondo' => $solicitud->file('imagen_fondo'),
                'imagen_firma_docente' => $solicitud->file('imagen_firma_docente'),
                'imagen_firma_director' => $solicitud->file('imagen_firma_director'),
            ],
        );

        return back()->with('success', 'Plantilla y configuración del certificado guardadas para este evento.');
    }

    /**
     * Restablece los textos, ponente y temario desde los datos actuales del curso.
     */
    public function restablecer(Curso $curso): RedirectResponse
    {
        Gate::authorize('gestionarAcademico', $curso);

        $this->servicioConfiguracion->restablecerDesdeCurso($curso);

        return back()->with('success', 'Se recuperaron los datos, ponente y temario desde la información del curso.');
    }

    /**
     * Retorna los datos enriquecidos del diploma para previsualizar o imprimir desde el curso.
     */
    public function datosInscripcion(Curso $curso, Inscripcion $inscripcion): JsonResponse
    {
        Gate::authorize('gestionarAcademico', $curso);

        if ($inscripcion->curso_id !== $curso->id) {
            abort(404);
        }

        $curso->loadMissing(['configuracionCertificado', 'materiales', 'docente']);
        $inscripcion->setRelation('curso', $curso);

        return response()->json([
            'exito' => true,
            'registro' => ServicioCertificado::obtenerDatosCertificado($inscripcion, true, false),
        ]);
    }
}

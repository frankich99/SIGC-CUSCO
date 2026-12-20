<?php

namespace App\Http\Controllers;

use App\Enums\EstadoCurso;
use App\Enums\EstadoInscripcion;
use App\Models\Curso;
use App\Models\Inscripcion;
use App\Services\ServicioCertificado;
use App\Services\ServicioEvaluacionAcademica;
use App\Services\ServicioNotificacionCurso;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ControladorActaCurso extends Controller
{
    public function __construct(private readonly ServicioEvaluacionAcademica $servicioEvaluacion) {}

    /**
     * Cierra oficialmente el acta de calificaciones y asistencias del curso.
     */
    public function cerrar(Curso $curso): RedirectResponse
    {
        Gate::authorize('gestionarAcademico', $curso);

        $seCerro = DB::transaction(function () use ($curso): bool {
            $cursoBloqueado = Curso::query()
                ->whereKey($curso->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($cursoBloqueado->actaEstaCerrada()) {
                return false;
            }

            $inscripciones = $cursoBloqueado->inscripciones()
                ->with('registrosAsistencia')
                ->where('estado', '!=', EstadoInscripcion::Cancelado->value)
                ->lockForUpdate()
                ->get();

            foreach ($inscripciones as $inscripcion) {
                $evaluacion = $this->servicioEvaluacion->evaluar($cursoBloqueado, $inscripcion);

                $inscripcion->update([
                    'sesiones_asistidas' => $evaluacion['sesiones_asistidas'],
                    'estado' => $evaluacion['estado']->value,
                ]);
            }

            $cursoBloqueado->update([
                'acta_cerrada_en' => now(),
                'acta_cerrada_por' => Auth::id(),
                'estado' => EstadoCurso::Concluido->value,
            ]);

            return true;
        });

        if (! $seCerro) {
            return back()->with('error', 'El acta oficial de este curso ya fue cerrada anteriormente.');
        }

        return back()->with('success', '¡Acta oficial del curso cerrada exitosamente! Se recalcularon las asistencias y condiciones finales de todos los participantes.');
    }

    /**
     * Reabre un acta oficial cerrada (exclusivo para Administrador), revocando certificados previos.
     */
    public function reabrir(Curso $curso): RedirectResponse
    {
        Gate::authorize('reabrirActa', $curso);

        $seReabrio = DB::transaction(function () use ($curso): bool {
            $cursoBloqueado = Curso::query()
                ->whereKey($curso->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $cursoBloqueado->actaEstaCerrada()) {
                return false;
            }

            $cursoBloqueado->inscripciones()->update([
                'codigo_certificado' => null,
                'hash_certificado' => null,
                'certificado_emitido_en' => null,
            ]);

            $cursoBloqueado->inscripciones()
                ->whereIn('estado', [
                    EstadoInscripcion::Aprobado->value,
                    EstadoInscripcion::Reprobado->value,
                ])
                ->update([
                    'estado' => EstadoInscripcion::EnCurso->value,
                ]);

            $cursoBloqueado->update([
                'acta_cerrada_en' => null,
                'acta_cerrada_por' => null,
                'estado' => EstadoCurso::EnCurso->value,
            ]);

            return true;
        });

        if (! $seReabrio) {
            return back()->with('error', 'El acta oficial del curso ya se encuentra abierta.');
        }

        return back()->with('success', '¡Acta oficial reactivada exitosamente! Los certificados previos quedaron invalidados hasta el nuevo cierre.');
    }

    /**
     * Emite en lote certificados digitales firmados con HMAC-SHA-256 para todos los aprobados.
     */
    public function emitirEnLote(Curso $curso, ServicioNotificacionCurso $servicioNotificacion): RedirectResponse
    {
        Gate::authorize('gestionarAcademico', $curso);

        /** @var Collection<int, Inscripcion> $emitidasNuevas */
        $emitidasNuevas = DB::transaction(function () use ($curso): Collection {
            $cursoBloqueado = Curso::query()
                ->whereKey($curso->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $cursoBloqueado->actaEstaCerrada()) {
                throw ValidationException::withMessages([
                    'certificado' => 'El acta debe estar cerrada oficialmente antes de emitir los certificados.',
                ]);
            }

            $inscripcionesAprobadas = $cursoBloqueado->inscripciones()
                ->where('estado', EstadoInscripcion::Aprobado->value)
                ->with(['registrosAsistencia', 'usuario'])
                ->lockForUpdate()
                ->get();

            $evaluaciones = [];
            foreach ($inscripcionesAprobadas as $inscripcion) {
                $inscripcion->setRelation('curso', $cursoBloqueado);
                $evaluacion = $this->servicioEvaluacion->evaluar($cursoBloqueado, $inscripcion);

                if (! $evaluacion['aprobado']) {
                    throw ValidationException::withMessages([
                        'certificado' => "La inscripción de {$inscripcion->nombre_completo} no cumple los requisitos para certificación.",
                    ]);
                }

                $evaluaciones[$inscripcion->id] = $evaluacion;
            }

            $recienEmitidas = new Collection;
            foreach ($inscripcionesAprobadas as $inscripcion) {
                $esNuevo = empty($inscripcion->codigo_certificado);
                $inscripcion->sesiones_asistidas = $evaluaciones[$inscripcion->id]['sesiones_asistidas'];
                $inscripcion->codigo_certificado = $inscripcion->codigo_certificado ?: ServicioCertificado::generarCodigoCertificado($inscripcion);
                $inscripcion->hash_certificado = ServicioCertificado::firmar($inscripcion);
                $inscripcion->certificado_emitido_en = $inscripcion->certificado_emitido_en ?: Carbon::now();
                $inscripcion->save();

                if ($esNuevo) {
                    $recienEmitidas->push($inscripcion);
                }
            }

            return $recienEmitidas;
        });

        foreach ($emitidasNuevas as $inscripcion) {
            $servicioNotificacion->notificarCertificadoEmitido($curso, $inscripcion);
        }

        $cantidadEmitidos = $emitidasNuevas->count();

        if ($cantidadEmitidos === 0) {
            return back()->with('info', 'No hay nuevos certificados pendientes de emisión; todos los aprobados ya contaban con certificado oficial.');
        }

        return back()->with('success', "Se emitieron exitosamente {$cantidadEmitidos} certificados oficiales con sello HMAC-SHA-256.");
    }
}

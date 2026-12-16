<?php

namespace App\Http\Controllers;

use App\Enums\EstadoCurso;
use App\Enums\EstadoInscripcion;
use App\Http\Requests\ActualizarInscripcionRequest;
use App\Http\Requests\GuardarInscripcionRequest;
use App\Models\Curso;
use App\Models\Inscripcion;
use App\Models\Usuario;
use App\Services\GeneradorQrSvg;
use App\Services\ServicioAsistencia;
use App\Services\ServicioCertificado;
use App\Services\ServicioEvaluacionAcademica;
use App\Services\ServicioNotificacionCurso;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ControladorInscripcion extends Controller
{
    /**
     * Registra una nueva inscripción de participante en la capacitación con control atómico de vacantes.
     */
    public function guardar(
        GuardarInscripcionRequest $solicitud,
        Curso $curso,
        ServicioNotificacionCurso $servicioNotificacion,
    ): RedirectResponse {
        $datosValidados = $solicitud->validated();

        $usuario = $solicitud->user();
        $esPersonal = $usuario instanceof Usuario && ($usuario->esAdmin() || ($usuario->esDocente() && $curso->docente_id === $usuario->id));

        if ($usuario instanceof Usuario && ! $esPersonal && $usuario->dni && $usuario->dni !== $datosValidados['dni']) {
            throw ValidationException::withMessages([
                'dni' => 'El DNI de la inscripción debe coincidir con el DNI de tu cuenta.',
            ]);
        }

        $inscripcionCreada = DB::transaction(function () use ($curso, $datosValidados, $usuario, $esPersonal): Inscripcion {
            $cursoBloqueado = Curso::query()
                ->whereKey($curso->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $esPersonal) {
                $valorEstado = is_string($cursoBloqueado->estado)
                    ? $cursoBloqueado->estado
                    : $cursoBloqueado->estado->value;

                if ($valorEstado !== EstadoCurso::Abierto->value) {
                    throw ValidationException::withMessages([
                        'dni' => 'Esta capacitación no se encuentra abierta para inscripciones actualmente.',
                    ]);
                }

                $cuposOcupados = $cursoBloqueado->inscripciones()
                    ->where('estado', '!=', EstadoInscripcion::Cancelado->value)
                    ->count();

                if ($cuposOcupados >= $cursoBloqueado->capacidad) {
                    throw ValidationException::withMessages([
                        'dni' => 'Las vacantes para esta capacitación se han agotado (aforo completo).',
                    ]);
                }
            }

            $yaExiste = Inscripcion::query()
                ->where('curso_id', $cursoBloqueado->getKey())
                ->where('dni', $datosValidados['dni'])
                ->exists();

            if ($yaExiste) {
                throw ValidationException::withMessages([
                    'dni' => 'Ya existe una inscripción registrada con este DNI para esta capacitación.',
                ]);
            }

            $usuarioId = null;
            $datosParticipante = $datosValidados;

            if ($usuario instanceof Usuario && $usuario->dni && $usuario->dni === $datosValidados['dni']) {
                $usuarioId = $usuario->id;
                $datosParticipante['nombres'] = $usuario->name;
                $datosParticipante['paterno'] = $usuario->paterno ?? $datosValidados['paterno'];
                $datosParticipante['materno'] = $usuario->materno ?? $datosValidados['materno'] ?? null;
                $datosParticipante['correo'] = $usuario->email;
                $datosParticipante['telefono'] = $usuario->telefono ?? $datosValidados['telefono'] ?? null;
                $datosParticipante['unidad_organica'] = $datosValidados['unidad_organica'] ?? $usuario->unidad_organica ?? null;
                $datosParticipante['cargo'] = $datosValidados['cargo'] ?? $usuario->cargo ?? null;
                $datosParticipante['regimen_laboral'] = $datosValidados['regimen_laboral'] ?? $usuario->regimen_laboral ?? null;

                if (! $usuario->unidad_organica && ! empty($datosParticipante['unidad_organica'])) {
                    $usuario->update([
                        'unidad_organica' => $datosParticipante['unidad_organica'],
                        'cargo' => $datosParticipante['cargo'],
                        'regimen_laboral' => $datosParticipante['regimen_laboral'],
                    ]);
                }
            }

            return Inscripcion::create([
                'curso_id' => $cursoBloqueado->id,
                'usuario_id' => $usuarioId,
                'dni' => $datosParticipante['dni'],
                'nombres' => mb_strtoupper($datosParticipante['nombres']),
                'paterno' => mb_strtoupper($datosParticipante['paterno']),
                'materno' => ! empty($datosParticipante['materno']) ? mb_strtoupper($datosParticipante['materno']) : null,
                'correo' => $datosParticipante['correo'],
                'telefono' => $datosParticipante['telefono'] ?? null,
                'unidad_organica' => $datosParticipante['unidad_organica'] ?? null,
                'cargo' => $datosParticipante['cargo'] ?? null,
                'regimen_laboral' => $datosParticipante['regimen_laboral'] ?? null,
                'estado' => 'inscrito',
                'sesiones_asistidas' => 0,
            ]);
        });

        $servicioNotificacion->notificarInscripcionConfirmada($curso, $inscripcionCreada);

        return back()->with('success', '¡Inscripción confirmada exitosamente! Tu vacante para "'.$curso->titulo.'" ha sido reservada.');
    }

    /**
     * Actualiza datos administrativos o calificación de una inscripción mientras el acta esté abierta.
     */
    public function actualizar(ActualizarInscripcionRequest $solicitud, Inscripcion $inscripcion): RedirectResponse
    {
        $this->verificarActaAbierta($inscripcion);

        $inscripcion->update($solicitud->validated());

        return back()->with('success', "Inscripción de {$inscripcion->nombre_completo} actualizada correctamente.");
    }

    /**
     * Incrementa una asistencia rápida de sesión para una inscripción.
     */
    public function registrarAsistencia(Inscripcion $inscripcion, ServicioAsistencia $servicioAsistencia): RedirectResponse
    {
        Gate::authorize('gestionar', $inscripcion);

        $registro = $servicioAsistencia->registrarSiguiente(
            $inscripcion,
            'presente',
            'manual',
            Auth::id(),
        );

        if ($registro === null) {
            return back()->with('error', 'Todas las sesiones de esta inscripción ya cuentan con registro de asistencia.');
        }

        $inscripcion->refresh();

        return back()->with('success', "Asistencia registrada para {$inscripcion->nombre_completo} (sesión {$registro->numero_sesion}, total {$inscripcion->sesiones_asistidas} sesiones).");
    }

    /**
     * Emite un certificado individual tras verificar cierre de acta y aprobación.
     */
    public function generarCertificado(
        Inscripcion $inscripcion,
        ServicioEvaluacionAcademica $servicioEvaluacion,
        ServicioNotificacionCurso $servicioNotificacion,
    ): RedirectResponse {
        Gate::authorize('gestionar', $inscripcion);

        $curso = $inscripcion->curso;
        if (! $curso->actaEstaCerrada()) {
            throw ValidationException::withMessages([
                'certificado' => 'El acta debe estar cerrada oficialmente antes de emitir certificados.',
            ]);
        }

        $evaluacion = $servicioEvaluacion->evaluar($curso, $inscripcion);

        $inscripcion->update([
            'sesiones_asistidas' => $evaluacion['sesiones_asistidas'],
        ]);
        $inscripcion->refresh();

        if (! $evaluacion['aprobado']) {
            throw ValidationException::withMessages([
                'certificado' => 'El participante no cumple los requisitos de asistencia y nota para recibir un certificado.',
            ]);
        }

        $inscripcion->update([
            'estado' => EstadoInscripcion::Aprobado->value,
            'codigo_certificado' => $inscripcion->codigo_certificado ?: ServicioCertificado::generarCodigoCertificado($inscripcion),
            'hash_certificado' => ServicioCertificado::firmar($inscripcion),
            'certificado_emitido_en' => $inscripcion->certificado_emitido_en ?: now(),
        ]);

        $inscripcionActualizada = $inscripcion->refresh();
        $datosDiploma = ServicioCertificado::obtenerDatosCertificado($inscripcionActualizada);
        $servicioNotificacion->notificarCertificadoEmitido($curso, $inscripcionActualizada);

        return back()->with('success', "Certificado emitido exitosamente con código {$datosDiploma['codigo_certificado']}.");
    }

    /**
     * Genera el código QR SVG de la credencial personal de inscripción.
     */
    public function qrCredencial(Inscripcion $inscripcion, GeneradorQrSvg $generadorQr): JsonResponse
    {
        Gate::authorize('verCredencial', $inscripcion);

        $codigo = $inscripcion->codigo_credencial;

        return response()->json([
            'codigo' => $codigo,
            'svg' => $generadorQr->generar($codigo, 260),
        ]);
    }

    /**
     * Elimina una inscripción mientras el acta no haya sido cerrada ni tenga certificado emitido.
     */
    public function eliminar(Inscripcion $inscripcion): RedirectResponse
    {
        Gate::authorize('eliminar', $inscripcion);
        $this->verificarActaAbierta($inscripcion);

        if (! empty($inscripcion->codigo_certificado) || ! empty($inscripcion->certificado_emitido_en)) {
            throw ValidationException::withMessages([
                'inscripcion' => 'No se puede retirar una inscripción que ya cuenta con un certificado oficial emitido.',
            ]);
        }

        $nombre = $inscripcion->nombre_completo;
        $inscripcion->delete();

        return back()->with('success', "Participante {$nombre} retirado de la capacitación.");
    }

    private function verificarActaAbierta(Inscripcion $inscripcion): void
    {
        if ($inscripcion->curso->actaEstaCerrada()) {
            throw ValidationException::withMessages([
                'curso' => 'El acta oficial está cerrada. Reabra el acta antes de modificar inscripciones o notas.',
            ]);
        }
    }
}

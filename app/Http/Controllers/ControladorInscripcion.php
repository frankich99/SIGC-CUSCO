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
use Illuminate\Support\Carbon;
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
                if (! empty($usuario->paterno)) {
                    $datosParticipante['nombres'] = $usuario->name;
                    $datosParticipante['paterno'] = $usuario->paterno;
                    $datosParticipante['materno'] = ($usuario->materno !== null && trim($usuario->materno) !== '')
                        ? $usuario->materno
                        : ($datosValidados['materno'] ?? null);
                }
                $datosParticipante['correo'] = $usuario->email;

                $telefonoEnviado = is_string($datosValidados['telefono'] ?? null) ? trim($datosValidados['telefono']) : '';
                $datosParticipante['telefono'] = ($usuario->telefono !== null && trim($usuario->telefono) !== '')
                    ? $usuario->telefono
                    : ($telefonoEnviado !== '' ? $telefonoEnviado : null);

                $unidadEnviada = is_string($datosValidados['unidad_organica'] ?? null) ? trim($datosValidados['unidad_organica']) : '';
                $cargoEnviado = is_string($datosValidados['cargo'] ?? null) ? trim($datosValidados['cargo']) : '';
                $regimenEnviado = is_string($datosValidados['regimen_laboral'] ?? null) ? trim($datosValidados['regimen_laboral']) : '';

                $datosParticipante['unidad_organica'] = $unidadEnviada !== '' ? $unidadEnviada : $usuario->unidad_organica;
                $datosParticipante['cargo'] = $cargoEnviado !== '' ? $cargoEnviado : $usuario->cargo;
                $datosParticipante['regimen_laboral'] = $regimenEnviado !== '' ? $regimenEnviado : $usuario->regimen_laboral;

                $camposPerfilActualizar = [];
                if (($usuario->unidad_organica === null || trim($usuario->unidad_organica) === '') && $unidadEnviada !== '') {
                    $camposPerfilActualizar['unidad_organica'] = $unidadEnviada;
                }
                if (($usuario->cargo === null || trim($usuario->cargo) === '') && $cargoEnviado !== '') {
                    $camposPerfilActualizar['cargo'] = $cargoEnviado;
                }
                if (($usuario->regimen_laboral === null || trim($usuario->regimen_laboral) === '') && $regimenEnviado !== '') {
                    $camposPerfilActualizar['regimen_laboral'] = $regimenEnviado;
                }

                if ($camposPerfilActualizar !== []) {
                    $usuario->update($camposPerfilActualizar);
                }
            }

            $maternoNormalizado = is_string($datosParticipante['materno'] ?? null) ? trim($datosParticipante['materno']) : '';
            $telefonoNormalizado = is_string($datosParticipante['telefono'] ?? null) ? trim($datosParticipante['telefono']) : '';
            $unidadNormalizada = is_string($datosParticipante['unidad_organica'] ?? null) ? trim($datosParticipante['unidad_organica']) : '';
            $cargoNormalizado = is_string($datosParticipante['cargo'] ?? null) ? trim($datosParticipante['cargo']) : '';
            $regimenNormalizado = is_string($datosParticipante['regimen_laboral'] ?? null) ? trim($datosParticipante['regimen_laboral']) : '';

            return Inscripcion::create([
                'curso_id' => $cursoBloqueado->id,
                'usuario_id' => $usuarioId,
                'dni' => $datosParticipante['dni'],
                'nombres' => mb_strtoupper($datosParticipante['nombres']),
                'paterno' => mb_strtoupper($datosParticipante['paterno']),
                'materno' => $maternoNormalizado !== '' ? mb_strtoupper($maternoNormalizado) : null,
                'correo' => mb_strtolower(trim((string) $datosParticipante['correo'])),
                'telefono' => $telefonoNormalizado !== '' ? $telefonoNormalizado : null,
                'unidad_organica' => $unidadNormalizada !== '' ? $unidadNormalizada : null,
                'cargo' => $cargoNormalizado !== '' ? $cargoNormalizado : null,
                'regimen_laboral' => $regimenNormalizado !== '' ? $regimenNormalizado : null,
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
        DB::transaction(function () use ($solicitud, $inscripcion): void {
            $cursoBloqueado = Curso::query()->whereKey($inscripcion->curso_id)->lockForUpdate()->firstOrFail();
            if ($cursoBloqueado->actaEstaCerrada()) {
                throw ValidationException::withMessages([
                    'curso' => 'El acta oficial está cerrada. Reabra el acta antes de modificar inscripciones o notas.',
                ]);
            }

            $inscripcionBloqueada = Inscripcion::query()->whereKey($inscripcion->getKey())->lockForUpdate()->firstOrFail();
            $inscripcionBloqueada->update($solicitud->validated());
        });

        $inscripcion->refresh();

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

        /** @var array{curso: Curso, inscripcion: Inscripcion, es_nuevo: bool} $resultado */
        $resultado = DB::transaction(function () use ($inscripcion, $servicioEvaluacion): array {
            $cursoBloqueado = Curso::query()
                ->whereKey($inscripcion->curso_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $cursoBloqueado->actaEstaCerrada()) {
                throw ValidationException::withMessages([
                    'certificado' => 'El acta debe estar cerrada oficialmente antes de emitir certificados.',
                ]);
            }

            $inscripcionBloqueada = Inscripcion::query()
                ->whereKey($inscripcion->getKey())
                ->with('registrosAsistencia')
                ->lockForUpdate()
                ->firstOrFail();
            $inscripcionBloqueada->setRelation('curso', $cursoBloqueado);

            $evaluacion = $servicioEvaluacion->evaluar($cursoBloqueado, $inscripcionBloqueada);
            $inscripcionBloqueada->sesiones_asistidas = $evaluacion['sesiones_asistidas'];

            if (! $evaluacion['aprobado']) {
                $inscripcionBloqueada->save();

                throw ValidationException::withMessages([
                    'certificado' => 'El participante no cumple los requisitos de asistencia y nota para recibir un certificado.',
                ]);
            }

            $esNuevo = empty($inscripcionBloqueada->codigo_certificado);

            // Asignar codigo_certificado ANTES de firmar HMAC-SHA-256 (bug crítico C2).
            $inscripcionBloqueada->estado = EstadoInscripcion::Aprobado->value;
            $inscripcionBloqueada->codigo_certificado = $inscripcionBloqueada->codigo_certificado
                ?: ServicioCertificado::generarCodigoCertificado($inscripcionBloqueada);
            $inscripcionBloqueada->hash_certificado = ServicioCertificado::firmar($inscripcionBloqueada);
            $inscripcionBloqueada->certificado_emitido_en = $inscripcionBloqueada->certificado_emitido_en ?: Carbon::now();
            $inscripcionBloqueada->save();

            return [
                'curso' => $cursoBloqueado,
                'inscripcion' => $inscripcionBloqueada,
                'es_nuevo' => $esNuevo,
            ];
        });

        $inscripcionActualizada = $resultado['inscripcion'];
        if ($resultado['es_nuevo']) {
            $servicioNotificacion->notificarCertificadoEmitido($resultado['curso'], $inscripcionActualizada);
        }

        return back()->with('success', "Certificado emitido exitosamente con código {$inscripcionActualizada->codigo_certificado}.");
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

        $nombre = DB::transaction(function () use ($inscripcion): string {
            $cursoBloqueado = Curso::query()->whereKey($inscripcion->curso_id)->lockForUpdate()->firstOrFail();
            if ($cursoBloqueado->actaEstaCerrada()) {
                throw ValidationException::withMessages([
                    'curso' => 'El acta oficial está cerrada. Reabra el acta antes de modificar inscripciones o notas.',
                ]);
            }

            $inscripcionBloqueada = Inscripcion::query()->whereKey($inscripcion->getKey())->lockForUpdate()->firstOrFail();
            if (! empty($inscripcionBloqueada->codigo_certificado) || ! empty($inscripcionBloqueada->certificado_emitido_en)) {
                throw ValidationException::withMessages([
                    'inscripcion' => 'No se puede retirar una inscripción que ya cuenta con un certificado oficial emitido.',
                ]);
            }

            $nombreParticipante = $inscripcionBloqueada->nombre_completo;
            $inscripcionBloqueada->delete();

            return $nombreParticipante;
        });

        return back()->with('success', "Participante {$nombre} retirado de la capacitación.");
    }
}

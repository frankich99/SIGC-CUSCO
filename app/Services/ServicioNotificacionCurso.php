<?php

namespace App\Services;

use App\Enums\EstadoCurso;
use App\Enums\EstadoInscripcion;
use App\Models\AvisoCurso;
use App\Models\Curso;
use App\Models\Inscripcion;
use App\Models\Usuario;
use App\Notifications\NotificacionParticipanteCurso;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

class ServicioNotificacionCurso
{
    /**
     * Envía un recordatorio o aviso masivo a todos los participantes activos de una capacitación.
     */
    public function enviarComunicadoMasivo(
        Curso $curso,
        string $tipo,
        string $titulo,
        string $mensaje,
        ?int $emisorId = null,
    ): AvisoCurso {
        $inscripciones = $curso->inscripciones()
            ->with('usuario')
            ->where('estado', '!=', EstadoInscripcion::Cancelado->value)
            ->get();

        $urlAccion = route('cursos.mostrar', $curso);
        $notificacion = new NotificacionParticipanteCurso(
            categoria: $tipo,
            titulo: $titulo,
            mensaje: $mensaje,
            cursoId: $curso->id,
            codigoCurso: (string) $curso->codigo,
            tituloCurso: (string) $curso->titulo,
            urlAccion: $urlAccion,
        );

        $cantidadNotificados = 0;
        $usuariosNotificados = [];
        $correosNotificados = [];

        $dnis = $inscripciones->pluck('dni')->filter()->unique()->values()->all();
        $usuariosPorDni = empty($dnis)
            ? collect()
            : Usuario::query()->whereIn('dni', $dnis)->get()->keyBy('dni');

        foreach ($inscripciones as $inscripcion) {
            $usuarioDestino = $inscripcion->usuario ?? ($inscripcion->dni ? $usuariosPorDni->get($inscripcion->dni) : null);

            if ($usuarioDestino instanceof Usuario) {
                if (in_array($usuarioDestino->id, $usuariosNotificados, true)) {
                    continue;
                }

                $this->despacharSeguro($usuarioDestino, $notificacion);
                $usuariosNotificados[] = $usuarioDestino->id;
                if (! empty($usuarioDestino->email)) {
                    $correosNotificados[] = mb_strtolower($usuarioDestino->email);
                }
                $cantidadNotificados++;

                continue;
            }

            $correo = mb_strtolower(trim((string) $inscripcion->correo));
            if ($correo !== '' && ! in_array($correo, $correosNotificados, true)) {
                $this->despacharCorreoBajoDemandaSeguro($correo, $notificacion);
                $correosNotificados[] = $correo;
                $cantidadNotificados++;
            }
        }

        return $curso->avisos()->create([
            'enviado_por' => $emisorId,
            'tipo' => $tipo,
            'titulo' => $titulo,
            'mensaje' => $mensaje,
            'cantidad_destinatarios' => $cantidadNotificados,
            'enviado_en' => now(),
        ]);
    }

    /**
     * Notifica al participante la confirmación de su inscripción, fechas, modalidad y credencial.
     */
    public function notificarInscripcionConfirmada(Curso $curso, Inscripcion $inscripcion): void
    {
        $inicio = Carbon::parse($curso->fecha_inicio)->format('d/m/Y');
        $fin = Carbon::parse($curso->fecha_fin)->format('d/m/Y');
        $modalidad = ucfirst((string) ($curso->modalidad ?: 'presencial'));
        $credencial = $inscripcion->codigo_credencial;

        $mensaje = "Tu inscripción en \"{$curso->titulo}\" fue confirmada. Fechas: {$inicio} al {$fin} ({$curso->horas} hrs., modalidad {$modalidad}). Código de credencial: {$credencial}.";

        $notificacion = new NotificacionParticipanteCurso(
            categoria: 'inscripcion',
            titulo: 'Confirmación de inscripción',
            mensaje: $mensaje,
            cursoId: $curso->id,
            codigoCurso: (string) $curso->codigo,
            tituloCurso: (string) $curso->titulo,
            urlAccion: route('cursos.mostrar', $curso),
            etiquetaAccion: 'Ver capacitación y credencial',
        );

        $this->notificarInscripcionIndividual($inscripcion, $notificacion);
    }

    /**
     * Emite aviso automático a los inscritos cuando cambian fechas, modalidad, sala virtual o estado del curso.
     *
     * @param  array<string, mixed>  $atributosOriginales
     */
    public function notificarCursoModificado(Curso $curso, array $atributosOriginales, ?int $actorId = null): ?AvisoCurso
    {
        $tieneInscritosActivos = $curso->inscripciones()
            ->where('estado', '!=', EstadoInscripcion::Cancelado->value)
            ->exists();

        if (! $tieneInscritosActivos) {
            return null;
        }

        $cambios = [];

        $inicioAnterior = isset($atributosOriginales['fecha_inicio']) ? Carbon::parse((string) $atributosOriginales['fecha_inicio'])->toDateString() : null;
        $inicioNuevo = Carbon::parse($curso->fecha_inicio)->toDateString();
        $finAnterior = isset($atributosOriginales['fecha_fin']) ? Carbon::parse((string) $atributosOriginales['fecha_fin'])->toDateString() : null;
        $finNuevo = Carbon::parse($curso->fecha_fin)->toDateString();

        if ($inicioAnterior !== $inicioNuevo || $finAnterior !== $finNuevo) {
            $cambios[] = 'Fechas actualizadas: '.Carbon::parse($inicioNuevo)->format('d/m/Y').' al '.Carbon::parse($finNuevo)->format('d/m/Y');
        }

        $modalidadAnterior = (string) ($atributosOriginales['modalidad'] ?? '');
        $modalidadNueva = (string) ($curso->modalidad ?? '');
        if ($modalidadAnterior !== '' && $modalidadAnterior !== $modalidadNueva) {
            $cambios[] = 'Modalidad actualizada a '.ucfirst($modalidadNueva);
        }

        $estadoAnterior = $atributosOriginales['estado'] instanceof EstadoCurso
            ? $atributosOriginales['estado']->value
            : (string) ($atributosOriginales['estado'] ?? '');
        $estadoNuevo = $curso->estado instanceof EstadoCurso
            ? $curso->estado->value
            : (string) $curso->estado;

        if ($estadoAnterior !== '' && $estadoAnterior !== $estadoNuevo) {
            $etiquetaEstado = EstadoCurso::tryFrom($estadoNuevo)?->etiqueta() ?? $estadoNuevo;
            $cambios[] = "Estado del programa: {$etiquetaEstado}";
        }

        $enlaceAnterior = trim((string) ($atributosOriginales['enlace_reunion_virtual'] ?? ''));
        $enlaceNuevo = trim((string) ($curso->enlace_reunion_virtual ?? ''));
        if ($enlaceAnterior !== $enlaceNuevo && $enlaceNuevo !== '') {
            $cambios[] = 'Se actualizó el enlace de sala virtual';
        }

        if (empty($cambios)) {
            return null;
        }

        $resumen = 'Se registraron modificaciones en la actividad formativa: '.implode(' · ', $cambios).'.';

        return $this->enviarComunicadoMasivo(
            curso: $curso,
            tipo: AvisoCurso::TIPO_MODIFICACION,
            titulo: 'Actualización de fechas y programación',
            mensaje: $resumen,
            emisorId: $actorId,
        );
    }

    /**
     * Notifica al participante aprobado la emisión oficial de su certificado digital verificable.
     */
    public function notificarCertificadoEmitido(Curso $curso, Inscripcion $inscripcion): void
    {
        if (empty($inscripcion->codigo_certificado)) {
            return;
        }

        $urlVerificacion = route('certificados.indice', ['codigo' => $inscripcion->codigo_certificado]);
        $mensaje = "Tu certificado oficial para \"{$curso->titulo}\" ha sido emitido con código {$inscripcion->codigo_certificado} y sello criptográfico HMAC-SHA-256.";

        $notificacion = new NotificacionParticipanteCurso(
            categoria: 'certificado',
            titulo: 'Certificado digital emitido',
            mensaje: $mensaje,
            cursoId: $curso->id,
            codigoCurso: (string) $curso->codigo,
            tituloCurso: (string) $curso->titulo,
            urlAccion: $urlVerificacion,
            etiquetaAccion: 'Consultar y descargar certificado',
        );

        $this->notificarInscripcionIndividual($inscripcion, $notificacion);
    }

    private function notificarInscripcionIndividual(Inscripcion $inscripcion, NotificacionParticipanteCurso $notificacion): void
    {
        $usuarioDestino = $inscripcion->usuario;

        if (! $usuarioDestino instanceof Usuario && ! empty($inscripcion->dni)) {
            $usuarioDestino = Usuario::query()->where('dni', $inscripcion->dni)->first();
        }

        if ($usuarioDestino instanceof Usuario) {
            $this->despacharSeguro($usuarioDestino, $notificacion);

            return;
        }

        $correo = trim((string) $inscripcion->correo);
        if ($correo !== '') {
            $this->despacharCorreoBajoDemandaSeguro($correo, $notificacion);
        }
    }

    private function despacharSeguro(Usuario $usuario, NotificacionParticipanteCurso $notificacion): void
    {
        try {
            $usuario->notify($notificacion);
        } catch (Throwable $excepcion) {
            Log::warning('Advertencia en envío de correo; conservando notificación interna.', [
                'usuario_id' => $usuario->id,
                'error' => $excepcion->getMessage(),
            ]);

            try {
                Notification::sendNow([$usuario], $notificacion, ['database']);
            } catch (Throwable) {
                // Evita interrumpir la operación académica principal.
            }
        }
    }

    private function despacharCorreoBajoDemandaSeguro(string $correo, NotificacionParticipanteCurso $notificacion): void
    {
        try {
            Notification::route('mail', $correo)->notify($notificacion);
        } catch (Throwable $excepcion) {
            Log::warning('No se pudo despachar correo bajo demanda.', [
                'correo' => $correo,
                'error' => $excepcion->getMessage(),
            ]);
        }
    }
}

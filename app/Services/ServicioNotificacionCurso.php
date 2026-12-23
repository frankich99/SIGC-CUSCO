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
            ->orderByRaw('CASE WHEN usuario_id IS NULL THEN 1 ELSE 0 END')
            ->orderBy('id')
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

        foreach ($inscripciones as $inscripcion) {
            $usuarioDestino = $inscripcion->usuario;

            if ($usuarioDestino instanceof Usuario) {
                if (in_array($usuarioDestino->id, $usuariosNotificados, true)) {
                    continue;
                }

                $this->despacharSeguro($usuarioDestino, $notificacion);
                $usuariosNotificados[] = $usuarioDestino->id;
                if (! empty($usuarioDestino->email)) {
                    $correosNotificados[] = mb_strtolower(trim($usuarioDestino->email));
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
        $curso->loadMissing('docente');

        $inicio = Carbon::parse($curso->fecha_inicio)->format('d/m/Y');
        $fin = Carbon::parse($curso->fecha_fin)->format('d/m/Y');
        $modalidad = ucfirst((string) ($curso->modalidad ?: 'presencial'));
        $credencial = $inscripcion->codigo_credencial;
        $sesiones = max(1, (int) ($curso->total_sesiones ?: 1));
        $horas = max(0, (int) $curso->horas);
        $nombreParticipante = trim($inscripcion->nombre_completo) !== '' ? trim($inscripcion->nombre_completo) : 'Participante';

        $mensaje = "Tu vacante en \"{$curso->titulo}\" ha sido confirmada oficialmente. A continuación encontrarás el comprobante con los datos de tu inscripción y tu código de credencial personal.";

        $detalles = [
            'Participante' => $nombreParticipante,
            'DNI' => (string) $inscripcion->dni,
            'Código de credencial' => $credencial,
            'Capacitación' => "{$curso->titulo} ({$curso->codigo})",
            'Fechas' => "{$inicio} al {$fin}",
            'Duración' => "{$horas} horas académicas · {$sesiones} sesiones",
            'Modalidad' => $modalidad,
            'Ponente / Docente' => (string) $curso->nombre_docente_mostrar,
        ];

        if (! empty($inscripcion->unidad_organica)) {
            $detalles['Unidad orgánica'] = (string) $inscripcion->unidad_organica;
        }

        if (! empty($inscripcion->telefono)) {
            $detalles['Teléfono'] = (string) $inscripcion->telefono;
        }

        $enlaceVirtual = trim((string) ($curso->enlace_reunion_virtual ?? ''));
        if ($enlaceVirtual !== '' && preg_match('/^https?:\/\//i', $enlaceVirtual) === 1) {
            $detalles['Sala virtual'] = $enlaceVirtual;
        }

        $notaPie = 'Conserva este correo: podrás marcar tu asistencia con código QR en cada sesión y, al cumplir los requisitos de aprobación, descargar tu certificado digital verificable.';

        // Solo se incluye la invitación para activar cuenta cuando la inscripción no está vinculada a un usuario.
        $invitacionAcceso = null;
        if ($inscripcion->usuario_id === null) {
            $correoNormalizado = mb_strtolower(trim((string) $inscripcion->correo));
            $parametrosRegistro = array_filter([
                'email' => $correoNormalizado !== '' ? $correoNormalizado : null,
                'dni' => trim((string) $inscripcion->dni) !== '' ? trim((string) $inscripcion->dni) : null,
            ]);
            $parametrosLogin = array_filter([
                'email' => $correoNormalizado !== '' ? $correoNormalizado : null,
            ]);

            $invitacionAcceso = [
                'registro_url' => route('register', $parametrosRegistro),
                'login_url' => route('login', $parametrosLogin),
            ];
        }

        $notificacion = new NotificacionParticipanteCurso(
            categoria: 'inscripcion',
            titulo: 'Confirmación de inscripción',
            mensaje: $mensaje,
            cursoId: $curso->id,
            codigoCurso: (string) $curso->codigo,
            tituloCurso: (string) $curso->titulo,
            urlAccion: route('cursos.mostrar', $curso),
            etiquetaAccion: 'Ver capacitación y credencial',
            nombreParticipante: $nombreParticipante,
            detalles: $detalles,
            notaPie: $notaPie,
            invitacionAcceso: $invitacionAcceso,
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

        if ($usuarioDestino instanceof Usuario) {
            $this->despacharSeguro($usuarioDestino, $notificacion);

            return;
        }

        $correo = mb_strtolower(trim((string) $inscripcion->correo));
        if ($correo !== '') {
            $this->despacharCorreoBajoDemandaSeguro($correo, $notificacion);
        }
    }

    private function despacharSeguro(Usuario $usuario, NotificacionParticipanteCurso $notificacion): void
    {
        // Enviar database y mail por separado evita duplicar el registro interno cuando falla SMTP.
        try {
            Notification::sendNow([$usuario], $notificacion, ['database']);
        } catch (Throwable $excepcion) {
            Log::warning('No se pudo guardar notificación interna.', [
                'usuario_id' => $usuario->id,
                'error' => $excepcion->getMessage(),
            ]);
        }

        try {
            // Envío inmediato para que el correo llegue aunque no exista un worker de colas activo.
            Notification::sendNow([$usuario], $notificacion->soloCorreo(), ['mail']);
        } catch (Throwable $excepcion) {
            Log::warning('Advertencia en envío de correo; la notificación interna ya fue conservada.', [
                'usuario_id' => $usuario->id,
                'error' => $excepcion->getMessage(),
            ]);
        }
    }

    private function despacharCorreoBajoDemandaSeguro(string $correo, NotificacionParticipanteCurso $notificacion): void
    {
        try {
            Notification::route('mail', $correo)->notifyNow($notificacion);
        } catch (Throwable $excepcion) {
            Log::warning('No se pudo despachar correo bajo demanda.', [
                'correo' => $correo,
                'error' => $excepcion->getMessage(),
            ]);
        }
    }
}

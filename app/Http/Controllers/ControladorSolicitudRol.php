<?php

namespace App\Http\Controllers;

use App\Enums\RolUsuario;
use App\Models\SolicitudRol;
use App\Models\Usuario;
use App\Notifications\NotificacionSolicitudRol;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class ControladorSolicitudRol extends Controller
{
    /**
     * Registra una solicitud de ascenso de rol (docente o administrador) y notifica al Super Administrador.
     */
    public function guardar(Request $solicitud): RedirectResponse
    {
        /** @var Usuario $usuario */
        $usuario = $solicitud->user();

        if ($usuario->esSuperAdmin()) {
            return back()->with('info', 'Tu cuenta ya posee el rol de Super Administrador con acceso total.');
        }

        $datos = $solicitud->validate([
            'rol_solicitado' => [
                'required',
                'string',
                Rule::in([RolUsuario::Docente->value, RolUsuario::Admin->value]),
            ],
            'motivo' => ['required', 'string', 'min:15', 'max:1000'],
            'referencia' => ['nullable', 'string', 'max:180'],
        ], [
            'rol_solicitado.required' => 'Selecciona el rol que deseas solicitar.',
            'rol_solicitado.in' => 'Solo puedes solicitar los roles de Docente / Instructor o Administrador.',
            'motivo.required' => 'Explica brevemente el motivo de tu solicitud.',
            'motivo.min' => 'La justificación debe tener al menos 15 caracteres.',
            'motivo.max' => 'La justificación no puede exceder los 1000 caracteres.',
        ]);

        $rolActualEnum = $usuario->rol instanceof RolUsuario
            ? $usuario->rol
            : (RolUsuario::tryFrom((string) $usuario->rol) ?? RolUsuario::Participante);
        $rolSolicitadoEnum = RolUsuario::from((string) $datos['rol_solicitado']);

        if ($rolSolicitadoEnum->nivel() <= $rolActualEnum->nivel()) {
            throw ValidationException::withMessages([
                'rol_solicitado' => 'Ya posees este rol o un nivel de permisos superior.',
            ]);
        }

        $solicitudCreada = DB::transaction(function () use ($usuario, $rolActualEnum, $rolSolicitadoEnum, $datos): SolicitudRol {
            $tienePendiente = SolicitudRol::query()
                ->where('usuario_id', $usuario->id)
                ->where('estado', SolicitudRol::ESTADO_PENDIENTE)
                ->lockForUpdate()
                ->exists();

            if ($tienePendiente) {
                throw ValidationException::withMessages([
                    'rol_solicitado' => 'Ya tienes una solicitud de rol pendiente de revisión.',
                ]);
            }

            $referencia = is_string($datos['referencia'] ?? null) ? trim($datos['referencia']) : '';

            return SolicitudRol::create([
                'usuario_id' => $usuario->id,
                'rol_actual' => $rolActualEnum->value,
                'rol_solicitado' => $rolSolicitadoEnum->value,
                'motivo' => trim((string) $datos['motivo']),
                'referencia' => $referencia !== '' ? $referencia : null,
                'estado' => SolicitudRol::ESTADO_PENDIENTE,
            ]);
        });

        $solicitudCreada->setRelation('usuario', $usuario);
        $notificacion = NotificacionSolicitudRol::desdeModelo($solicitudCreada, 'nueva');

        $superAdmins = Usuario::query()
            ->where('rol', RolUsuario::SuperAdmin->value)
            ->get();

        foreach ($superAdmins as $superAdmin) {
            $this->despacharSeguro($superAdmin, $notificacion);
        }

        return back()->with(
            'success',
            'Solicitud enviada al Super Administrador. Te notificaremos por correo cuando sea revisada.',
        );
    }

    /**
     * Aprueba una solicitud pendiente y otorga automáticamente el rol solicitado (solo Super Administrador).
     */
    public function aprobar(Request $solicitud, SolicitudRol $solicitudRol): RedirectResponse
    {
        Gate::authorize('gestionarSolicitudesRol', Usuario::class);

        /** @var Usuario $revisor */
        $revisor = $solicitud->user();

        $datos = $solicitud->validate([
            'observacion_revision' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var SolicitudRol $actualizada */
        $actualizada = DB::transaction(function () use ($solicitudRol, $revisor, $datos): SolicitudRol {
            $bloqueada = SolicitudRol::query()
                ->whereKey($solicitudRol->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $bloqueada->estaPendiente()) {
                throw ValidationException::withMessages([
                    'solicitud' => 'Esta solicitud ya fue resuelta anteriormente.',
                ]);
            }

            $solicitante = Usuario::query()
                ->whereKey($bloqueada->usuario_id)
                ->lockForUpdate()
                ->firstOrFail();

            $rolSolicitadoEnum = RolUsuario::tryFrom($bloqueada->rol_solicitado);

            if ($rolSolicitadoEnum === null || $rolSolicitadoEnum === RolUsuario::SuperAdmin) {
                throw ValidationException::withMessages([
                    'solicitud' => 'No es posible asignar ese rol desde una solicitud.',
                ]);
            }

            if ($solicitante->esSuperAdmin()) {
                throw ValidationException::withMessages([
                    'solicitud' => 'No se puede modificar el rol de una cuenta Super Administrador.',
                ]);
            }

            $observacion = is_string($datos['observacion_revision'] ?? null) ? trim($datos['observacion_revision']) : '';

            $solicitante->rol = $rolSolicitadoEnum;
            $solicitante->save();

            $bloqueada->estado = SolicitudRol::ESTADO_APROBADA;
            $bloqueada->revisado_por = $revisor->id;
            $bloqueada->observacion_revision = $observacion !== '' ? $observacion : null;
            $bloqueada->revisado_en = Carbon::now();
            $bloqueada->save();

            $bloqueada->setRelation('usuario', $solicitante);

            return $bloqueada;
        });

        $this->despacharSeguro(
            $actualizada->usuario,
            NotificacionSolicitudRol::desdeModelo($actualizada, 'aprobada'),
        );

        $etiquetaRol = RolUsuario::tryFrom($actualizada->rol_solicitado)?->etiqueta() ?? $actualizada->rol_solicitado;

        return back()->with(
            'success',
            "Solicitud aprobada: {$actualizada->usuario->nombre_completo} ahora tiene el rol de {$etiquetaRol}.",
        );
    }

    /**
     * Rechaza una solicitud pendiente dejando constancia de la observación (solo Super Administrador).
     */
    public function rechazar(Request $solicitud, SolicitudRol $solicitudRol): RedirectResponse
    {
        Gate::authorize('gestionarSolicitudesRol', Usuario::class);

        /** @var Usuario $revisor */
        $revisor = $solicitud->user();

        $datos = $solicitud->validate([
            'observacion_revision' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var SolicitudRol $actualizada */
        $actualizada = DB::transaction(function () use ($solicitudRol, $revisor, $datos): SolicitudRol {
            $bloqueada = SolicitudRol::query()
                ->whereKey($solicitudRol->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $bloqueada->estaPendiente()) {
                throw ValidationException::withMessages([
                    'solicitud' => 'Esta solicitud ya fue resuelta anteriormente.',
                ]);
            }

            $observacion = is_string($datos['observacion_revision'] ?? null) ? trim($datos['observacion_revision']) : '';

            $bloqueada->estado = SolicitudRol::ESTADO_RECHAZADA;
            $bloqueada->revisado_por = $revisor->id;
            $bloqueada->observacion_revision = $observacion !== '' ? $observacion : null;
            $bloqueada->revisado_en = Carbon::now();
            $bloqueada->save();

            $bloqueada->load('usuario');

            return $bloqueada;
        });

        $this->despacharSeguro(
            $actualizada->usuario,
            NotificacionSolicitudRol::desdeModelo($actualizada, 'rechazada'),
        );

        return back()->with(
            'success',
            "Solicitud de {$actualizada->usuario->nombre_completo} rechazada correctamente.",
        );
    }

    private function despacharSeguro(Usuario $destinatario, NotificacionSolicitudRol $notificacion): void
    {
        try {
            Notification::sendNow([$destinatario], $notificacion, ['database']);
        } catch (Throwable $excepcion) {
            Log::warning('No se pudo guardar notificación interna de solicitud de rol.', [
                'usuario_id' => $destinatario->id,
                'error' => $excepcion->getMessage(),
            ]);
        }

        try {
            Notification::send([$destinatario], $notificacion->soloCorreo());
        } catch (Throwable $excepcion) {
            Log::warning('No se pudo enviar correo de solicitud de rol.', [
                'usuario_id' => $destinatario->id,
                'error' => $excepcion->getMessage(),
            ]);
        }
    }
}

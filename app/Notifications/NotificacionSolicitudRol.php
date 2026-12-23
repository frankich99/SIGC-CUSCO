<?php

namespace App\Notifications;

use App\Enums\RolUsuario;
use App\Models\SolicitudRol;
use App\Models\Usuario;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NotificacionSolicitudRol extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [5, 15];

    /**
     * @param  array<int, string>|null  $canalesForzados
     */
    public function __construct(
        public readonly string $evento,
        public readonly int $solicitudId,
        public readonly string $nombreSolicitante,
        public readonly string $correoSolicitante,
        public readonly ?string $dniSolicitante,
        public readonly string $rolActual,
        public readonly string $rolSolicitado,
        public readonly string $motivo,
        public readonly ?string $referencia,
        public readonly ?string $observacionRevision = null,
        public readonly ?array $canalesForzados = null,
    ) {}

    public function soloCorreo(): self
    {
        return new self(
            evento: $this->evento,
            solicitudId: $this->solicitudId,
            nombreSolicitante: $this->nombreSolicitante,
            correoSolicitante: $this->correoSolicitante,
            dniSolicitante: $this->dniSolicitante,
            rolActual: $this->rolActual,
            rolSolicitado: $this->rolSolicitado,
            motivo: $this->motivo,
            referencia: $this->referencia,
            observacionRevision: $this->observacionRevision,
            canalesForzados: ['mail'],
        );
    }

    public static function desdeModelo(SolicitudRol $solicitud, string $evento): self
    {
        $solicitante = $solicitud->usuario;

        return new self(
            evento: $evento,
            solicitudId: $solicitud->id,
            nombreSolicitante: $solicitante->nombre_completo,
            correoSolicitante: $solicitante->email,
            dniSolicitante: $solicitante->dni,
            rolActual: $solicitud->rol_actual,
            rolSolicitado: $solicitud->rol_solicitado,
            motivo: $solicitud->motivo,
            referencia: $solicitud->referencia,
            observacionRevision: $solicitud->observacion_revision,
        );
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notificable): array
    {
        if ($this->canalesForzados !== null) {
            return $this->canalesForzados;
        }

        if ($notificable instanceof Usuario) {
            return ['database', 'mail'];
        }

        return ['mail'];
    }

    public function toMail(object $notificable): MailMessage
    {
        $etiquetaActual = RolUsuario::tryFrom($this->rolActual)?->etiqueta() ?? $this->rolActual;
        $etiquetaSolicitada = RolUsuario::tryFrom($this->rolSolicitado)?->etiqueta() ?? $this->rolSolicitado;
        $nombreDestinatario = $notificable instanceof Usuario ? $notificable->nombre_completo : 'Usuario';

        if ($this->evento === 'nueva') {
            $detalles = [
                'Solicitante' => $this->nombreSolicitante,
                'Correo' => $this->correoSolicitante,
                'DNI' => $this->dniSolicitante ?: 'No registrado',
                'Rol actual' => $etiquetaActual,
                'Rol solicitado' => $etiquetaSolicitada,
                'Justificación' => $this->motivo,
            ];

            if (! empty($this->referencia)) {
                $detalles['Referencia / Unidad'] = $this->referencia;
            }

            $url = route('usuarios.indice', ['tab' => 'solicitudes']);

            return (new MailMessage)
                ->subject("[SIGC-MDSJ] Nueva solicitud de rol: {$etiquetaSolicitada} — {$this->nombreSolicitante}")
                ->greeting("¡Hola, {$nombreDestinatario}!")
                ->line("{$this->nombreSolicitante} ha solicitado cambiar su rol a {$etiquetaSolicitada}.")
                ->action('Revisar solicitud en el panel', $url)
                ->salutation('Atentamente, Sistema Integral de Gestión de Capacitaciones (SIGC-MDSJ)')
                ->view('correos.notificacion-mdsj', [
                    'tituloCabecera' => 'Nueva solicitud de rol - SIGC-MDSJ',
                    'etiquetaCategoria' => 'Solicitud de Permisos',
                    'colorBadgeBg' => '#fef3c7',
                    'colorBadgeBorde' => '#fcd34d',
                    'colorBadgeTexto' => '#92400e',
                    'saludo' => "¡Hola, {$nombreDestinatario}!",
                    'subtitulo' => "Nueva solicitud para el rol de {$etiquetaSolicitada}",
                    'lineas' => [
                        'Un usuario registrado ha enviado una solicitud formal de ascenso de permisos desde su panel personal. Revisa el sustento antes de aprobar o rechazar la solicitud.',
                    ],
                    'tituloDetalles' => 'Datos de la solicitud',
                    'detalles' => $detalles,
                    'accionTexto' => 'Revisar y resolver solicitud',
                    'accionUrl' => $url,
                    'notaPie' => 'Solo el Super Administrador puede aprobar solicitudes hacia el rol de Administrador o gestionar permisos elevados.',
                ]);
        }

        $aprobada = $this->evento === 'aprobada';
        $detalles = [
            'Rol anterior' => $etiquetaActual,
            'Rol solicitado' => $etiquetaSolicitada,
            'Estado' => $aprobada ? 'Aprobada' : 'Rechazada',
        ];

        if (! empty($this->observacionRevision)) {
            $detalles['Observación'] = $this->observacionRevision;
        }

        $url = $aprobada ? route('panel') : route('profile.edit');

        return (new MailMessage)
            ->subject($aprobada
                ? "[SIGC-MDSJ] ¡Tu solicitud de rol {$etiquetaSolicitada} fue aprobada!"
                : "[SIGC-MDSJ] Resultado de tu solicitud de rol ({$etiquetaSolicitada})")
            ->greeting("¡Hola, {$this->nombreSolicitante}!")
            ->line($aprobada
                ? "Tu solicitud para el rol {$etiquetaSolicitada} ha sido aprobada."
                : "Tu solicitud para el rol {$etiquetaSolicitada} no fue aprobada.")
            ->action($aprobada ? 'Ingresar a mi panel' : 'Ver mi perfil', $url)
            ->salutation('Atentamente, Sistema Integral de Gestión de Capacitaciones (SIGC-MDSJ)')
            ->view('correos.notificacion-mdsj', [
                'tituloCabecera' => 'Resultado de solicitud de rol - SIGC-MDSJ',
                'etiquetaCategoria' => $aprobada ? 'Solicitud Aprobada' : 'Solicitud Rechazada',
                'colorBadgeBg' => $aprobada ? '#dcfce7' : '#fee2e2',
                'colorBadgeBorde' => $aprobada ? '#86efac' : '#fca5a5',
                'colorBadgeTexto' => $aprobada ? '#166534' : '#991b1b',
                'saludo' => "¡Hola, {$this->nombreSolicitante}!",
                'subtitulo' => $aprobada
                    ? "Ahora cuentas con el rol de {$etiquetaSolicitada}"
                    : "Tu solicitud para {$etiquetaSolicitada} fue revisada",
                'lineas' => [
                    $aprobada
                        ? 'El Super Administrador ha aprobado tu solicitud de permisos en SIGC-MDSJ. Ya puedes ingresar a tu panel con las nuevas herramientas habilitadas.'
                        : 'El Super Administrador ha revisado tu solicitud y, por el momento, no fue aprobada. Si necesitas más información, revisa la observación o comunícate con Administración.',
                ],
                'tituloDetalles' => 'Detalle de resolución',
                'detalles' => $detalles,
                'accionTexto' => $aprobada ? 'Ingresar a mi panel' : 'Ir a mi perfil',
                'accionUrl' => $url,
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notificable): array
    {
        $etiquetaSolicitada = RolUsuario::tryFrom($this->rolSolicitado)?->etiqueta() ?? $this->rolSolicitado;

        if ($this->evento === 'nueva') {
            return [
                'categoria' => 'solicitud_rol',
                'titulo' => "Nueva solicitud: {$etiquetaSolicitada}",
                'mensaje' => "{$this->nombreSolicitante} solicita ser {$etiquetaSolicitada}.",
                'curso_id' => null,
                'codigo_curso' => 'RBAC',
                'titulo_curso' => 'Gestión de Permisos',
                'url_accion' => route('usuarios.indice', ['tab' => 'solicitudes']),
            ];
        }

        $aprobada = $this->evento === 'aprobada';

        return [
            'categoria' => 'solicitud_rol',
            'titulo' => $aprobada ? "Rol aprobado: {$etiquetaSolicitada}" : "Solicitud rechazada: {$etiquetaSolicitada}",
            'mensaje' => $aprobada
                ? "El Super Administrador aprobó tu cambio al rol {$etiquetaSolicitada}."
                : 'Tu solicitud de cambio de rol fue rechazada'.($this->observacionRevision ? ": {$this->observacionRevision}" : '.'),
            'curso_id' => null,
            'codigo_curso' => 'RBAC',
            'titulo_curso' => 'Gestión de Permisos',
            'url_accion' => $aprobada ? route('panel') : route('profile.edit'),
        ];
    }
}

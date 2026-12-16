<?php

namespace App\Notifications;

use App\Models\Usuario;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NotificacionParticipanteCurso extends Notification
{
    public function __construct(
        public readonly string $categoria,
        public readonly string $titulo,
        public readonly string $mensaje,
        public readonly int $cursoId,
        public readonly string $codigoCurso,
        public readonly string $tituloCurso,
        public readonly string $urlAccion,
        public readonly string $etiquetaAccion = 'Ver detalles de la capacitación',
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notificable): array
    {
        if ($notificable instanceof Usuario) {
            return ['database', 'mail'];
        }

        return ['mail'];
    }

    public function toMail(object $notificable): MailMessage
    {
        $nombreDestinatario = $notificable instanceof Usuario ? $notificable->nombre_completo : 'Participante';

        return (new MailMessage)
            ->subject("[SIGC] {$this->titulo} — {$this->codigoCurso}")
            ->greeting("Hola, {$nombreDestinatario}:")
            ->line("Capacitación: {$this->tituloCurso} ({$this->codigoCurso})")
            ->line($this->mensaje)
            ->action($this->etiquetaAccion, $this->urlAccion)
            ->salutation('Atentamente, Sistema Integral de Gestión de Capacitaciones (SIGC-CUSCO)');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notificable): array
    {
        return [
            'categoria' => $this->categoria,
            'titulo' => $this->titulo,
            'mensaje' => $this->mensaje,
            'curso_id' => $this->cursoId,
            'codigo_curso' => $this->codigoCurso,
            'titulo_curso' => $this->tituloCurso,
            'url_accion' => $this->urlAccion,
        ];
    }
}

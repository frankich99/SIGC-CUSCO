<?php

namespace App\Notifications;

use App\Models\Usuario;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NotificacionParticipanteCurso extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [5, 15];

    /**
     * @param  array<string, string>  $detalles
     * @param  array{registro_url: string, login_url: string}|null  $invitacionAcceso
     * @param  array<int, string>|null  $canalesForzados
     */
    public function __construct(
        public readonly string $categoria,
        public readonly string $titulo,
        public readonly string $mensaje,
        public readonly int $cursoId,
        public readonly string $codigoCurso,
        public readonly string $tituloCurso,
        public readonly string $urlAccion,
        public readonly string $etiquetaAccion = 'Ver detalles de la capacitación',
        public readonly ?string $nombreParticipante = null,
        public readonly array $detalles = [],
        public readonly ?string $notaPie = null,
        public readonly ?array $invitacionAcceso = null,
        public readonly ?array $canalesForzados = null,
    ) {}

    public function soloCorreo(): self
    {
        return new self(
            categoria: $this->categoria,
            titulo: $this->titulo,
            mensaje: $this->mensaje,
            cursoId: $this->cursoId,
            codigoCurso: $this->codigoCurso,
            tituloCurso: $this->tituloCurso,
            urlAccion: $this->urlAccion,
            etiquetaAccion: $this->etiquetaAccion,
            nombreParticipante: $this->nombreParticipante,
            detalles: $this->detalles,
            notaPie: $this->notaPie,
            invitacionAcceso: $this->invitacionAcceso,
            canalesForzados: ['mail'],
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
        $nombreLimpio = $this->nombreParticipante !== null ? trim($this->nombreParticipante) : '';
        $nombreDestinatario = $nombreLimpio !== ''
            ? $nombreLimpio
            : ($notificable instanceof Usuario ? $notificable->nombre_completo : 'Participante');

        $saludo = "¡Hola, {$nombreDestinatario}!";
        $etiquetaCategoria = match ($this->categoria) {
            'inscripcion' => 'Inscripción Confirmada',
            'certificado' => 'Certificado Digital Emitido',
            'modificacion' => 'Actualización de Programación',
            'recordatorio' => 'Recordatorio Oficial',
            default => 'Aviso Institucional',
        };

        $coloresBadge = match ($this->categoria) {
            'inscripcion' => ['bg' => '#e0f2fe', 'borde' => '#7dd3fc', 'texto' => '#0c4a6e'],
            'certificado' => ['bg' => '#fef3c7', 'borde' => '#fcd34d', 'texto' => '#92400e'],
            'modificacion' => ['bg' => '#ffedd5', 'borde' => '#fdba74', 'texto' => '#9a3412'],
            default => ['bg' => '#e0f2fe', 'borde' => '#bae6fd', 'texto' => '#155e75'],
        };

        return (new MailMessage)
            ->subject("[SIGC-MDSJ] {$this->titulo} — {$this->codigoCurso}")
            ->greeting($saludo)
            ->line("Capacitación: {$this->tituloCurso} ({$this->codigoCurso})")
            ->line($this->mensaje)
            ->action($this->etiquetaAccion, $this->urlAccion)
            ->salutation('Atentamente, Sistema Integral de Gestión de Capacitaciones (SIGC-MDSJ)')
            ->view('correos.notificacion-mdsj', [
                'tituloCabecera' => "[SIGC-MDSJ] {$this->titulo}",
                'etiquetaCategoria' => $etiquetaCategoria,
                'colorBadgeBg' => $coloresBadge['bg'],
                'colorBadgeBorde' => $coloresBadge['borde'],
                'colorBadgeTexto' => $coloresBadge['texto'],
                'saludo' => $saludo,
                'subtitulo' => "Capacitación: {$this->tituloCurso} ({$this->codigoCurso})",
                'lineas' => [$this->mensaje],
                'detalles' => $this->detalles,
                'tituloDetalles' => $this->categoria === 'inscripcion' ? 'Resumen de tu inscripción' : 'Detalles',
                'accionTexto' => $this->etiquetaAccion,
                'accionUrl' => $this->urlAccion,
                'invitacionAcceso' => $this->invitacionAcceso,
                'notaPie' => $this->notaPie,
            ]);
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

<?php

namespace App\Notifications;

use App\Services\ServicioCodigoVerificacionCorreo;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class NotificacionCodigoVerificacionCorreo extends VerifyEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [5, 15];

    public function __construct(
        public readonly string $codigo,
        public readonly ?string $nombreDestinatario = null,
    ) {}

    /**
     * Construye el correo electrónico institucional con el código numérico de confirmación.
     */
    public function toMail(mixed $notifiable): MailMessage
    {
        $nombrePersonalizado = $this->nombreDestinatario !== null ? trim($this->nombreDestinatario) : '';

        if ($nombrePersonalizado !== '') {
            $nombre = $nombrePersonalizado;
        } elseif (is_object($notifiable) && isset($notifiable->name) && is_scalar($notifiable->name)) {
            $nombre = (string) $notifiable->name;
        } else {
            $nombre = 'Usuario';
        }

        $minutos = ServicioCodigoVerificacionCorreo::MINUTOS_EXPIRACION;
        $saludo = "¡Hola, {$nombre}!";

        return (new MailMessage)
            ->subject('Tu código de verificación es '.$this->codigo.' - SIGC-MDSJ')
            ->greeting($saludo)
            ->line('Gracias por registrarte en el Sistema Integral de Gestión de Capacitaciones de la Municipalidad Distrital de San Jerónimo (SIGC-MDSJ).')
            ->salutation("Saludos cordiales,\nSIGC-MDSJ")
            ->view('correos.notificacion-mdsj', [
                'tituloCabecera' => 'Código de verificación - SIGC-MDSJ',
                'etiquetaCategoria' => 'Verificación de Correo',
                'colorBadgeBg' => '#e0f2fe',
                'colorBadgeBorde' => '#7dd3fc',
                'colorBadgeTexto' => '#0c4a6e',
                'saludo' => $saludo,
                'subtitulo' => 'Confirma tu dirección de correo electrónico',
                'lineas' => [
                    'Gracias por registrarte en el Sistema Integral de Gestión de Capacitaciones de la Municipalidad Distrital de San Jerónimo (SIGC-MDSJ).',
                    'Ingresa el siguiente código de 6 dígitos en la pantalla de verificación para activar tu cuenta:',
                ],
                'codigoVerificacion' => $this->codigo,
                'expiracionMinutos' => $minutos,
                'notaPie' => 'Si no creaste una cuenta en la plataforma, puedes ignorar este mensaje con total seguridad.',
            ]);
    }
}

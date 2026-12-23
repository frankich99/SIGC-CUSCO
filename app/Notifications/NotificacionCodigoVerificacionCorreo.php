<?php

namespace App\Notifications;

use App\Models\Usuario;
use App\Services\ServicioCodigoVerificacionCorreo;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

class NotificacionCodigoVerificacionCorreo extends VerifyEmail
{
    public function __construct(
        public readonly string $codigo,
    ) {}

    /**
     * Construye el correo electrónico institucional con el código numérico de confirmación.
     *
     * @param  mixed  $notifiable
     */
    public function toMail($notifiable): MailMessage
    {
        $nombre = $notifiable instanceof Usuario
            ? $notifiable->name
            : (isset($notifiable->name) ? (string) $notifiable->name : 'Usuario');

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

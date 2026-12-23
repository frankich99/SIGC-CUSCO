<?php

use App\Models\Usuario;
use App\Notifications\NotificacionParticipanteCurso;
use Illuminate\Notifications\AnonymousNotifiable;
use Tests\TestCase;

uses(TestCase::class);

/**
 * Crea una notificación de prueba con datos deterministas del curso.
 */
function notificacionDePrueba(string $etiquetaAccion = 'Ver detalles de la capacitación'): NotificacionParticipanteCurso
{
    return new NotificacionParticipanteCurso(
        categoria: 'recordatorio',
        titulo: 'Inicio próximo de sesiones',
        mensaje: 'Las sesiones comienzan mañana a las 08:30 en el Auditorio Municipal.',
        cursoId: 42,
        codigoCurso: 'SIGC-2026-042',
        tituloCurso: 'Seguridad de la Información Municipal',
        urlAccion: 'https://sigc.mdsj.gob.pe/cursos/42',
        etiquetaAccion: $etiquetaAccion,
    );
}

it('envía por base de datos y correo a un Usuario y solo por correo a un destinatario anónimo', function (): void {
    $notificacion = notificacionDePrueba();
    $usuario = new Usuario;
    $usuario->setRawAttributes([
        'id' => 7,
        'name' => 'Ana',
        'paterno' => 'Quispe',
        'materno' => 'Mamani',
    ], true);
    $anonimo = new AnonymousNotifiable;

    expect($notificacion->via($usuario))->toBe(['database', 'mail']);
    expect($notificacion->via($anonimo))->toBe(['mail']);
});

it('construye el correo con asunto, saludo personalizado, acción y despedida institucional', function (): void {
    $notificacion = notificacionDePrueba('Ir al aula virtual');
    $usuario = new Usuario;
    $usuario->setRawAttributes([
        'id' => 7,
        'name' => 'Ana',
        'paterno' => 'Quispe',
        'materno' => 'Mamani',
    ], true);
    $anonimo = new AnonymousNotifiable;

    $correoUsuario = $notificacion->toMail($usuario);
    $correoAnonimo = $notificacion->toMail($anonimo);

    expect($correoUsuario->subject)->toBe('[SIGC-MDSJ] Inicio próximo de sesiones — SIGC-2026-042');
    expect($correoUsuario->greeting)->toBe('¡Hola, Ana Quispe Mamani!');
    expect($correoUsuario->introLines)->toBe([
        'Capacitación: Seguridad de la Información Municipal (SIGC-2026-042)',
        'Las sesiones comienzan mañana a las 08:30 en el Auditorio Municipal.',
    ]);
    expect($correoUsuario->actionText)->toBe('Ir al aula virtual');
    expect($correoUsuario->actionUrl)->toBe('https://sigc.mdsj.gob.pe/cursos/42');
    expect($correoUsuario->salutation)->toBe('Atentamente, Sistema Integral de Gestión de Capacitaciones (SIGC-MDSJ)');
    expect($correoAnonimo->greeting)->toBe('¡Hola, Participante!');
});

it('serializa exactamente las siete claves esperadas para la notificación en base de datos', function (): void {
    $notificacion = notificacionDePrueba();
    $usuario = new Usuario;

    $datos = $notificacion->toArray($usuario);

    expect($datos)->toBe([
        'categoria' => 'recordatorio',
        'titulo' => 'Inicio próximo de sesiones',
        'mensaje' => 'Las sesiones comienzan mañana a las 08:30 en el Auditorio Municipal.',
        'curso_id' => 42,
        'codigo_curso' => 'SIGC-2026-042',
        'titulo_curso' => 'Seguridad de la Información Municipal',
        'url_accion' => 'https://sigc.mdsj.gob.pe/cursos/42',
    ]);
});

<?php

use App\Enums\RolUsuario;
use App\Models\SolicitudRol;
use App\Models\Usuario;
use App\Notifications\NotificacionSolicitudRol;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;

it('asigna participante por defecto al registrarse y permite solicitar ascenso notificando al superadministrador', function (): void {
    Notification::fake();

    $superAdmin = Usuario::factory()->create([
        'email' => 'heall2099@gmail.com',
        'rol' => RolUsuario::SuperAdmin,
    ]);
    $participante = Usuario::factory()->create([
        'name' => 'Rosa',
        'paterno' => 'Huamán',
        'email' => 'rosa.huaman@mdsj.gob.pe',
        'dni' => '74112233',
        'rol' => RolUsuario::Participante,
    ]);

    $this->actingAs($participante)
        ->post(route('solicitudes-rol.guardar'), [
            'rol_solicitado' => 'docente',
            'referencia' => 'Gerencia de Desarrollo Social',
            'motivo' => 'Fui designada como instructora para el taller municipal de atención ciudadana.',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('solicitudes_rol', [
        'usuario_id' => $participante->id,
        'rol_actual' => 'participante',
        'rol_solicitado' => 'docente',
        'estado' => SolicitudRol::ESTADO_PENDIENTE,
    ]);

    Notification::assertSentTo(
        $superAdmin,
        NotificacionSolicitudRol::class,
        fn (NotificacionSolicitudRol $notificacion): bool => $notificacion->evento === 'nueva'
            && $notificacion->rolSolicitado === 'docente'
            && $notificacion->correoSolicitante === 'rosa.huaman@mdsj.gob.pe',
    );
});

it('impide solicitar superadmin y evita múltiples solicitudes pendientes simultáneas', function (): void {
    Notification::fake();

    $participante = Usuario::factory()->create(['rol' => RolUsuario::Participante]);

    $this->actingAs($participante)
        ->from(route('profile.edit'))
        ->post(route('solicitudes-rol.guardar'), [
            'rol_solicitado' => 'superadmin',
            'motivo' => 'Intento de escalación de privilegios a superadministrador.',
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasErrors('rol_solicitado');

    SolicitudRol::factory()->create([
        'usuario_id' => $participante->id,
        'rol_actual' => RolUsuario::Participante->value,
        'rol_solicitado' => RolUsuario::Docente->value,
        'estado' => SolicitudRol::ESTADO_PENDIENTE,
    ]);

    $this->actingAs($participante)
        ->from(route('profile.edit'))
        ->post(route('solicitudes-rol.guardar'), [
            'rol_solicitado' => 'admin',
            'motivo' => 'Solicito también administrador mientras tengo otra solicitud abierta.',
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasErrors('rol_solicitado');
});

it('permite únicamente al superadministrador aprobar o rechazar solicitudes de rol y actualiza al usuario', function (): void {
    Notification::fake();

    $superAdmin = Usuario::factory()->create(['rol' => RolUsuario::SuperAdmin]);
    $adminRegular = Usuario::factory()->administrador()->create();
    $solicitante = Usuario::factory()->create(['rol' => RolUsuario::Participante]);

    $solicitud = SolicitudRol::factory()->create([
        'usuario_id' => $solicitante->id,
        'rol_actual' => RolUsuario::Participante->value,
        'rol_solicitado' => RolUsuario::Admin->value,
        'estado' => SolicitudRol::ESTADO_PENDIENTE,
    ]);

    // Un admin estándar NO puede aprobar solicitudes de rol.
    $this->actingAs($adminRegular)
        ->post(route('solicitudes-rol.aprobar', $solicitud))
        ->assertForbidden();

    expect($solicitante->refresh()->rol)->toBe(RolUsuario::Participante);

    // El superadministrador ve la pestaña de solicitudes y la aprueba.
    $this->actingAs($superAdmin)
        ->get(route('usuarios.indice', ['tab' => 'solicitudes']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $pagina) => $pagina
            ->component('usuarios/Indice')
            ->where('es_superadmin', true)
            ->where('solicitudes_pendientes', 1)
            ->where('tab_inicial', 'solicitudes'),
        );

    $this->actingAs($superAdmin)
        ->post(route('solicitudes-rol.aprobar', $solicitud), [
            'observacion_revision' => 'Aprobado por designación oficial.',
        ])
        ->assertRedirect();

    expect($solicitante->refresh()->rol)->toBe(RolUsuario::Admin);
    expect($solicitud->refresh()->estado)->toBe(SolicitudRol::ESTADO_APROBADA);
    expect($solicitud->revisado_por)->toBe($superAdmin->id);

    Notification::assertSentTo(
        $solicitante,
        NotificacionSolicitudRol::class,
        fn (NotificacionSolicitudRol $notificacion): bool => $notificacion->evento === 'aprobada'
            && $notificacion->rolSolicitado === 'admin',
    );
});

it('protege la cuenta superadministrador frente a administradores estándar y auto-degradación', function (): void {
    $superAdmin = Usuario::factory()->create(['rol' => RolUsuario::SuperAdmin]);
    $adminRegular = Usuario::factory()->administrador()->create();
    $participante = Usuario::factory()->create(['rol' => RolUsuario::Participante]);

    // Un admin estándar no puede modificar al superadmin ni asignar rol admin/superadmin.
    $this->actingAs($adminRegular)
        ->put(route('usuarios.actualizar-rol', $superAdmin), ['rol' => 'participante'])
        ->assertForbidden();

    $this->actingAs($adminRegular)
        ->from(route('usuarios.indice'))
        ->put(route('usuarios.actualizar-rol', $participante), ['rol' => 'admin'])
        ->assertRedirect(route('usuarios.indice'))
        ->assertSessionHasErrors('rol');

    // El único superadmin no puede degradarse a sí mismo.
    $this->actingAs($superAdmin)
        ->from(route('usuarios.indice'))
        ->put(route('usuarios.actualizar-rol', $superAdmin), ['rol' => 'admin'])
        ->assertRedirect(route('usuarios.indice'))
        ->assertSessionHas('error');

    expect($superAdmin->refresh()->rol)->toBe(RolUsuario::SuperAdmin);
});

it('permite al superadministrador rechazar una solicitud registrando observación y notificando al solicitante', function (): void {
    Notification::fake();

    $superAdmin = Usuario::factory()->create(['rol' => RolUsuario::SuperAdmin]);
    $solicitante = Usuario::factory()->create(['rol' => RolUsuario::Participante]);
    $solicitud = SolicitudRol::factory()->create([
        'usuario_id' => $solicitante->id,
        'rol_solicitado' => RolUsuario::Docente->value,
        'estado' => SolicitudRol::ESTADO_PENDIENTE,
    ]);

    $this->actingAs($superAdmin)
        ->post(route('solicitudes-rol.rechazar', $solicitud), [
            'observacion_revision' => 'Falta confirmar asignación académica.',
        ])
        ->assertRedirect();

    expect($solicitante->refresh()->rol)->toBe(RolUsuario::Participante);
    expect($solicitud->refresh()->estado)->toBe(SolicitudRol::ESTADO_RECHAZADA);
    expect($solicitud->observacion_revision)->toBe('Falta confirmar asignación académica.');

    Notification::assertSentTo(
        $solicitante,
        NotificacionSolicitudRol::class,
        fn (NotificacionSolicitudRol $notificacion): bool => $notificacion->evento === 'rechazada',
    );
});

<?php

namespace App\Policies;

use App\Enums\RolUsuario;
use App\Models\Usuario;

class PoliticaUsuario
{
    public function verListado(Usuario $usuario): bool
    {
        return $usuario->esAdmin();
    }

    public function actualizarRol(Usuario $usuario, Usuario $usuarioObjetivo): bool
    {
        if ($usuario->esSuperAdmin()) {
            return true;
        }

        if (! $usuario->esAdmin()) {
            return false;
        }

        // Un Administrador estándar no puede modificar cuentas Super Administrador ni a otros Administradores.
        $rolObjetivo = $usuarioObjetivo->rol instanceof RolUsuario
            ? $usuarioObjetivo->rol
            : RolUsuario::tryFrom((string) $usuarioObjetivo->rol);

        return $rolObjetivo !== RolUsuario::SuperAdmin
            && ($rolObjetivo !== RolUsuario::Admin || $usuario->id === $usuarioObjetivo->id);
    }

    public function gestionarSolicitudesRol(Usuario $usuario): bool
    {
        return $usuario->esSuperAdmin();
    }
}

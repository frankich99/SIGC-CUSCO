<?php

namespace App\Policies;

use App\Models\Usuario;

class PoliticaUsuario
{
    public function verListado(Usuario $usuario): bool
    {
        return $usuario->esAdmin();
    }

    public function actualizarRol(Usuario $usuario, Usuario $usuarioObjetivo): bool
    {
        return $usuario->esAdmin();
    }
}

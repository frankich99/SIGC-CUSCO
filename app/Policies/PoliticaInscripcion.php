<?php

namespace App\Policies;

use App\Models\Inscripcion;
use App\Models\Usuario;

class PoliticaInscripcion
{
    public function gestionar(Usuario $usuario, Inscripcion $inscripcion): bool
    {
        if ($usuario->esAdmin()) {
            return true;
        }

        return $usuario->esDocente() && $inscripcion->curso->docente_id === $usuario->id;
    }

    public function verCredencial(Usuario $usuario, Inscripcion $inscripcion): bool
    {
        if ($inscripcion->usuario_id !== null && (int) $inscripcion->usuario_id === (int) $usuario->id) {
            return true;
        }

        return $this->gestionar($usuario, $inscripcion);
    }

    public function eliminar(Usuario $usuario, Inscripcion $inscripcion): bool
    {
        return $this->gestionar($usuario, $inscripcion);
    }
}

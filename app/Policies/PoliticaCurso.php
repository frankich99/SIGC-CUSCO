<?php

namespace App\Policies;

use App\Models\Curso;
use App\Models\Usuario;

class PoliticaCurso
{
    public function verCualquiera(?Usuario $usuario): bool
    {
        return true;
    }

    public function ver(?Usuario $usuario, Curso $curso): bool
    {
        return true;
    }

    public function crear(Usuario $usuario): bool
    {
        return $usuario->esAdmin() || $usuario->esDocente();
    }

    public function actualizar(Usuario $usuario, Curso $curso): bool
    {
        return $usuario->esAdmin() || ($usuario->esDocente() && $curso->docente_id === $usuario->id);
    }

    public function gestionarAsistencia(Usuario $usuario, Curso $curso): bool
    {
        return $this->actualizar($usuario, $curso);
    }

    public function gestionarAcademico(Usuario $usuario, Curso $curso): bool
    {
        return $this->actualizar($usuario, $curso);
    }

    public function reabrirActa(Usuario $usuario, Curso $curso): bool
    {
        return $usuario->esAdmin();
    }

    public function eliminar(Usuario $usuario, Curso $curso): bool
    {
        return $usuario->esAdmin();
    }
}

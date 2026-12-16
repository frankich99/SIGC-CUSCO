<?php

namespace App\Enums;

enum RolUsuario: string
{
    case Admin = 'admin';
    case Docente = 'docente';
    case Participante = 'participante';

    /**
     * Etiqueta legible del rol en español.
     */
    public function etiqueta(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::Docente => 'Docente / Instructor',
            self::Participante => 'Participante / Alumno',
        };
    }
}

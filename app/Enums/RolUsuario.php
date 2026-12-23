<?php

namespace App\Enums;

enum RolUsuario: string
{
    case SuperAdmin = 'superadmin';
    case Admin = 'admin';
    case Docente = 'docente';
    case Participante = 'participante';

    /**
     * Etiqueta legible del rol en español.
     */
    public function etiqueta(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Administrador',
            self::Admin => 'Administrador',
            self::Docente => 'Docente / Instructor',
            self::Participante => 'Participante / Alumno',
        };
    }

    /**
     * Jerarquía numérica para validar solicitudes de ascenso de rol.
     */
    public function nivel(): int
    {
        return match ($this) {
            self::Participante => 1,
            self::Docente => 2,
            self::Admin => 3,
            self::SuperAdmin => 4,
        };
    }
}

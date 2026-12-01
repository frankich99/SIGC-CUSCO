<?php

namespace App\Enums;

enum EnrollmentStatus: string
{
    case Inscrito = 'inscrito';
    case EnCurso = 'en_curso';
    case Aprobado = 'aprobado';
    case Reprobado = 'reprobado';
    case Cancelado = 'cancelado';

    /**
     * Etiqueta legible para reportes e interfaz.
     */
    public function label(): string
    {
        return match ($this) {
            self::Inscrito => 'Inscrito',
            self::EnCurso => 'En curso',
            self::Aprobado => 'Aprobado',
            self::Reprobado => 'Reprobado',
            self::Cancelado => 'Cancelado',
        };
    }

    /**
     * Determina si la matrícula ocupa una vacante activa.
     */
    public function isActive(): bool
    {
        return $this !== self::Cancelado;
    }

    /**
     * Estados considerados aún en proceso académico (antes de cierre de acta).
     *
     * @return list<string>
     */
    public static function inProgressValues(): array
    {
        return [
            self::Inscrito->value,
            self::EnCurso->value,
        ];
    }
}

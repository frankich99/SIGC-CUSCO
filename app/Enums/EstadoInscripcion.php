<?php

namespace App\Enums;

enum EstadoInscripcion: string
{
    case Inscrito = 'inscrito';
    case EnCurso = 'en_curso';
    case Aprobado = 'aprobado';
    case Reprobado = 'reprobado';
    case Cancelado = 'cancelado';

    /**
     * Etiqueta legible para reportes e interfaz.
     */
    public function etiqueta(): string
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
     * Determina si la inscripción ocupa una vacante activa.
     */
    public function estaActiva(): bool
    {
        return $this !== self::Cancelado;
    }

    /**
     * Estados considerados aún en proceso académico antes del cierre de acta.
     *
     * @return list<string>
     */
    public static function valoresEnProceso(): array
    {
        return [
            self::Inscrito->value,
            self::EnCurso->value,
        ];
    }
}

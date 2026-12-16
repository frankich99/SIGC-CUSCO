<?php

namespace App\Enums;

enum EstadoAsistencia: string
{
    case Presente = 'presente';
    case Tardanza = 'tardanza';
    case Falta = 'falta';
    case Parcial = 'parcial';
    case SinSalida = 'sin_salida';

    /**
     * Indica si este estado suma como asistencia efectiva para el porcentaje requerido.
     */
    public function cuentaParaAsistencia(): bool
    {
        return $this === self::Presente || $this === self::Tardanza;
    }

    /**
     * Valores persistidos que suman asistencia válida.
     *
     * @return list<string>
     */
    public static function valoresContabilizados(): array
    {
        return [
            self::Presente->value,
            self::Tardanza->value,
        ];
    }

    /**
     * Todos los estados válidos soportados en registros_asistencia.
     *
     * @return list<string>
     */
    public static function todosLosValores(): array
    {
        return array_map(
            static fn (self $estado): string => $estado->value,
            self::cases(),
        );
    }

    /**
     * Etiqueta formal en español.
     */
    public function etiqueta(): string
    {
        return match ($this) {
            self::Presente => 'Presente',
            self::Tardanza => 'Tardanza',
            self::Falta => 'Falta',
            self::Parcial => 'Asistencia parcial',
            self::SinSalida => 'Sin salida',
        };
    }
}

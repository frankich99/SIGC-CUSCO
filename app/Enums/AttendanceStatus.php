<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Presente = 'presente';
    case Tardanza = 'tardanza';
    case Falta = 'falta';
    case Parcial = 'parcial';
    case SinSalida = 'sin_salida';

    /**
     * Indica si este estado suma como asistencia efectiva para el porcentaje requerido.
     */
    public function countsForAttendance(): bool
    {
        return $this === self::Presente || $this === self::Tardanza;
    }

    /**
     * Lista de valores persistidos que cuentan como asistencia válida.
     *
     * @return list<string>
     */
    public static function countedValues(): array
    {
        return [
            self::Presente->value,
            self::Tardanza->value,
        ];
    }

    /**
     * Todos los valores de estado soportados en attendance_records.
     *
     * @return list<string>
     */
    public static function allValues(): array
    {
        return array_map(
            static fn (self $status): string => $status->value,
            self::cases(),
        );
    }

    /**
     * Etiqueta formal en español.
     */
    public function label(): string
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

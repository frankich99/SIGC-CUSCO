<?php

namespace App\Services;

use DateTimeInterface;
use Illuminate\Support\Carbon;
use Throwable;

class FormateadorAcademicoEspanol
{
    /**
     * @var array<int, string>
     */
    private const MESES_ESPANOL = [
        1 => 'enero',
        2 => 'febrero',
        3 => 'marzo',
        4 => 'abril',
        5 => 'mayo',
        6 => 'junio',
        7 => 'julio',
        8 => 'agosto',
        9 => 'setiembre',
        10 => 'octubre',
        11 => 'noviembre',
        12 => 'diciembre',
    ];

    /**
     * Formatea una fecha en prosa formal en español: "08 de octubre de 2026".
     */
    public function formatearFecha(Carbon|DateTimeInterface|string|null $fecha): string
    {
        if (! $fecha) {
            $mesActual = self::MESES_ESPANOL[(int) date('n')];

            return date('d').' de '.$mesActual.' de '.date('Y');
        }

        try {
            $instante = $fecha instanceof Carbon ? $fecha : Carbon::parse($fecha);
            $dia = str_pad((string) $instante->day, 2, '0', STR_PAD_LEFT);
            $mes = self::MESES_ESPANOL[$instante->month] ?? $instante->format('F');
            $anio = $instante->year;

            return "{$dia} de {$mes} de {$anio}";
        } catch (Throwable) {
            return $fecha instanceof DateTimeInterface ? $fecha->format('d/m/Y') : (string) $fecha;
        }
    }

    /**
     * Formatea un rango de fechas académicas en prosa formal en español.
     */
    public function formatearRangoFechas(
        Carbon|DateTimeInterface|string|null $fechaInicio,
        Carbon|DateTimeInterface|string|null $fechaFin,
    ): string {
        if (! $fechaInicio && ! $fechaFin) {
            $mesActual = self::MESES_ESPANOL[(int) date('n')];

            return "del 01 al 31 de {$mesActual} de ".date('Y');
        }

        try {
            $inicio = $fechaInicio ? ($fechaInicio instanceof Carbon ? $fechaInicio : Carbon::parse($fechaInicio)) : null;
            $fin = $fechaFin ? ($fechaFin instanceof Carbon ? $fechaFin : Carbon::parse($fechaFin)) : null;

            if ($inicio && ! $fin) {
                return 'a partir del '.$this->formatearFecha($inicio);
            }

            if (! $inicio && $fin) {
                return 'al '.$this->formatearFecha($fin);
            }

            /** @var Carbon $inicio */
            /** @var Carbon $fin */
            $diaInicio = str_pad((string) $inicio->day, 2, '0', STR_PAD_LEFT);
            $diaFin = str_pad((string) $fin->day, 2, '0', STR_PAD_LEFT);
            $mesInicio = self::MESES_ESPANOL[$inicio->month] ?? '';
            $mesFin = self::MESES_ESPANOL[$fin->month] ?? '';

            if ($inicio->year === $fin->year) {
                if ($inicio->month === $fin->month) {
                    return "del {$diaInicio} al {$diaFin} de {$mesFin} de {$fin->year}";
                }

                return "del {$diaInicio} de {$mesInicio} al {$diaFin} de {$mesFin} de {$fin->year}";
            }

            return "del {$diaInicio} de {$mesInicio} de {$inicio->year} al {$diaFin} de {$mesFin} de {$fin->year}";
        } catch (Throwable) {
            $textoInicio = $fechaInicio instanceof DateTimeInterface ? $fechaInicio->format('d/m/Y') : (string) ($fechaInicio ?? '');
            $textoFin = $fechaFin instanceof DateTimeInterface ? $fechaFin->format('d/m/Y') : (string) ($fechaFin ?? '');

            return "del {$textoInicio} al {$textoFin}";
        }
    }

    /**
     * Convierte una calificación vigesimal a su expresión literal oficial.
     */
    public function formatearNotaTexto(?float $nota): string
    {
        if ($nota === null) {
            return 'Acreditado por Participación';
        }

        // Las notas desaprobatorias (10.50 - 10.99) nunca deben redondearse a texto aprobatorio.
        if ($nota < 11.0) {
            $entero = (int) floor($nota);
            $textosDesaprobados = [
                10 => 'Diez',
                9 => 'Nueve',
                8 => 'Ocho',
                7 => 'Siete',
                6 => 'Seis',
                5 => 'Cinco',
                4 => 'Cuatro',
                3 => 'Tres',
                2 => 'Dos',
                1 => 'Uno',
                0 => 'Cero',
            ];

            $etiqueta = $textosDesaprobados[$entero] ?? null;
            if ($etiqueta === null) {
                return number_format($nota, 2).' - Desaprobado';
            }

            $valorMostrado = abs($nota - floor($nota)) < 0.001
                ? (string) $entero
                : number_format($nota, 2);

            return "{$etiqueta} ({$valorMostrado}) - Desaprobado";
        }

        $redondeada = (int) round($nota);

        $textosCalificacion = [
            20 => 'Veinte (20) - Sobresaliente con Excelencia',
            19 => 'Diecinueve (19) - Sobresaliente',
            18 => 'Dieciocho (18) - Distinguido',
            17 => 'Diecisiete (17) - Muy Bueno',
            16 => 'Dieciséis (16) - Bueno',
            15 => 'Quince (15) - Aprobado',
            14 => 'Catorce (14) - Aprobado',
            13 => 'Trece (13) - Regular',
            12 => 'Doce (12) - Regular',
            11 => 'Once (11) - Regular',
        ];

        return $textosCalificacion[$redondeada] ?? number_format($nota, 2);
    }
}

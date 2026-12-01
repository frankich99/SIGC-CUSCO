<?php

namespace App\Services;

use Illuminate\Support\Carbon;

class SpanishAcademicFormatter
{
    /**
     * Meses oficiales en español para certificaciones académicas.
     *
     * @var array<int, string>
     */
    private const SPANISH_MONTHS = [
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
    public function formatDate(Carbon|\DateTimeInterface|string|null $date): string
    {
        if (! $date) {
            $month = self::SPANISH_MONTHS[(int) date('n')];

            return date('d').' de '.$month.' de '.date('Y');
        }

        try {
            $carbon = $date instanceof Carbon ? $date : Carbon::parse($date);
            $day = str_pad((string) $carbon->day, 2, '0', STR_PAD_LEFT);
            $month = self::SPANISH_MONTHS[$carbon->month] ?? $carbon->format('F');
            $year = $carbon->year;

            return "{$day} de {$month} de {$year}";
        } catch (\Throwable) {
            return $date instanceof \DateTimeInterface ? $date->format('d/m/Y') : (string) $date;
        }
    }

    /**
     * Formatea el rango académico en prosa formal en español.
     */
    public function formatDateRange(Carbon|\DateTimeInterface|string|null $start, Carbon|\DateTimeInterface|string|null $end): string
    {
        if (! $start && ! $end) {
            $month = self::SPANISH_MONTHS[(int) date('n')];

            return "del 01 al 31 de {$month} de ".date('Y');
        }

        try {
            $carbonStart = $start ? ($start instanceof Carbon ? $start : Carbon::parse($start)) : null;
            $carbonEnd = $end ? ($end instanceof Carbon ? $end : Carbon::parse($end)) : null;

            if ($carbonStart && ! $carbonEnd) {
                return 'a partir del '.$this->formatDate($carbonStart);
            }

            if (! $carbonStart && $carbonEnd) {
                return 'al '.$this->formatDate($carbonEnd);
            }

            /** @var Carbon $carbonStart */
            /** @var Carbon $carbonEnd */
            $startDay = str_pad((string) $carbonStart->day, 2, '0', STR_PAD_LEFT);
            $endDay = str_pad((string) $carbonEnd->day, 2, '0', STR_PAD_LEFT);
            $startMonth = self::SPANISH_MONTHS[$carbonStart->month] ?? '';
            $endMonth = self::SPANISH_MONTHS[$carbonEnd->month] ?? '';

            if ($carbonStart->year === $carbonEnd->year) {
                if ($carbonStart->month === $carbonEnd->month) {
                    return "del {$startDay} al {$endDay} de {$endMonth} de {$carbonEnd->year}";
                }

                return "del {$startDay} de {$startMonth} al {$endDay} de {$endMonth} de {$carbonEnd->year}";
            }

            return "del {$startDay} de {$startMonth} de {$carbonStart->year} al {$endDay} de {$endMonth} de {$carbonEnd->year}";
        } catch (\Throwable) {
            $startStr = $start instanceof \DateTimeInterface ? $start->format('d/m/Y') : (string) ($start ?? '');
            $endStr = $end instanceof \DateTimeInterface ? $end->format('d/m/Y') : (string) ($end ?? '');

            return "del {$startStr} al {$endStr}";
        }
    }

    /**
     * Convierte la nota numérica vigesimal a su descripción académica oficial.
     */
    public function formatGradeText(?float $grade): string
    {
        if ($grade === null) {
            return 'Acreditado por Participación';
        }

        $rounded = (int) round($grade);

        $gradeTexts = [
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
            10 => 'Diez (10) - Desaprobado',
        ];

        return $gradeTexts[$rounded] ?? number_format($grade, 2);
    }
}

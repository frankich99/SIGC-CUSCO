<?php

use App\Services\FormateadorAcademicoEspanol;

it('formatea fechas individuales en prosa formal en español', function (string $entrada, string $esperado): void {
    $formateador = new FormateadorAcademicoEspanol;

    $resultado = $formateador->formatearFecha($entrada);

    expect($resultado)->toBe($esperado);
})->with([
    'mes de octubre con día de un dígito' => ['2026-10-08', '08 de octubre de 2026'],
    'mes de setiembre institucional en Perú' => ['2026-09-15', '15 de setiembre de 2026'],
    'inicio de año en enero' => ['2026-01-01', '01 de enero de 2026'],
]);

it('formatea rangos de fechas dentro del mismo mes, entre meses y entre años', function (
    ?string $inicio,
    ?string $fin,
    string $esperado,
): void {
    $formateador = new FormateadorAcademicoEspanol;

    $resultado = $formateador->formatearRangoFechas($inicio, $fin);

    expect($resultado)->toBe($esperado);
})->with([
    'mismo mes y mismo año' => ['2026-10-05', '2026-10-20', 'del 05 al 20 de octubre de 2026'],
    'distinto mes del mismo año' => ['2026-09-28', '2026-10-12', 'del 28 de setiembre al 12 de octubre de 2026'],
    'cruce de año académico' => ['2026-12-15', '2027-01-10', 'del 15 de diciembre de 2026 al 10 de enero de 2027'],
    'solo fecha de inicio' => ['2026-11-03', null, 'a partir del 03 de noviembre de 2026'],
]);

it('convierte calificaciones vigesimales a su expresión literal oficial', function (?float $nota, string $esperado): void {
    $formateador = new FormateadorAcademicoEspanol;

    $resultado = $formateador->formatearNotaTexto($nota);

    expect($resultado)->toBe($esperado);
})->with([
    'sin calificación numérica' => [null, 'Acreditado por Participación'],
    'nota máxima veinte' => [20.0, 'Veinte (20) - Sobresaliente con Excelencia'],
    'nota distinguida dieciocho' => [18.0, 'Dieciocho (18) - Distinguido'],
    'nota mínima aprobatoria once' => [11.0, 'Once (11) - Regular'],
    'nota desaprobatoria diez' => [10.0, 'Diez (10) - Desaprobado'],
    'nota menor a diez con decimales' => [8.5, '8.50'],
]);

<?php

use App\Services\FormateadorAcademicoEspanol;
use Illuminate\Support\Carbon;

it('formatea fechas individuales en prosa formal en español', function (
    Carbon|DateTimeInterface|string $entrada,
    string $esperado,
): void {
    $formateador = new FormateadorAcademicoEspanol;

    $resultado = $formateador->formatearFecha($entrada);

    expect($resultado)->toBe($esperado);
})->with([
    'mes de octubre con día de un dígito' => ['2026-10-08', '08 de octubre de 2026'],
    'mes de setiembre institucional en Perú' => ['2026-09-15', '15 de setiembre de 2026'],
    'inicio de año en enero' => ['2026-01-01', '01 de enero de 2026'],
    'instancia de Carbon' => [Carbon::create(2026, 5, 3), '03 de mayo de 2026'],
    'instancia de DateTimeImmutable' => [new DateTimeImmutable('2026-12-24'), '24 de diciembre de 2026'],
]);

it('formatea fechas nulas con la fecha actual en prosa formal y devuelve el texto original ante fechas inválidas', function (): void {
    $formateador = new FormateadorAcademicoEspanol;

    $fechaNula = $formateador->formatearFecha(null);
    $fechaInvalida = $formateador->formatearFecha('fecha-no-valida');

    expect($fechaNula)->toMatch('/^\d{2} de (enero|febrero|marzo|abril|mayo|junio|julio|agosto|setiembre|octubre|noviembre|diciembre) de \d{4}$/');
    expect($fechaInvalida)->toBe('fecha-no-valida');
});

it('formatea rangos de fechas dentro del mismo mes, entre meses, entre años y con extremos faltantes o inválidos', function (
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
    'solo fecha de fin' => [null, '2026-11-20', 'al 20 de noviembre de 2026'],
    'ambas fechas inválidas' => ['inicio-invalido', 'fin-invalido', 'del inicio-invalido al fin-invalido'],
    'solo inicio inválido' => ['inicio-invalido', '2026-11-20', 'del inicio-invalido al 2026-11-20'],
]);

it('formatea un rango con ambas fechas nulas usando el mes en curso', function (): void {
    $formateador = new FormateadorAcademicoEspanol;

    $resultado = $formateador->formatearRangoFechas(null, null);

    expect($resultado)->toMatch('/^del 01 al 31 de (enero|febrero|marzo|abril|mayo|junio|julio|agosto|setiembre|octubre|noviembre|diciembre) de \d{4}$/');
});

it('convierte calificaciones vigesimales a su expresión literal oficial', function (?float $nota, string $esperado): void {
    $formateador = new FormateadorAcademicoEspanol;

    $resultado = $formateador->formatearNotaTexto($nota);

    expect($resultado)->toBe($esperado);
})->with([
    'sin calificación numérica' => [null, 'Acreditado por Participación'],
    'nota máxima veinte' => [20.0, 'Veinte (20) - Sobresaliente con Excelencia'],
    'nota distinguida dieciocho' => [18.0, 'Dieciocho (18) - Distinguido'],
    'nota mínima aprobatoria once' => [11.0, 'Once (11) - Regular'],
    'nota desaprobatoria diez coma noventa y nueve' => [10.99, 'Diez (10.99) - Desaprobado'],
    'nota desaprobatoria diez coma cinco' => [10.5, 'Diez (10.50) - Desaprobado'],
    'nota desaprobatoria diez' => [10.0, 'Diez (10) - Desaprobado'],
    'nota desaprobatoria ocho coma cinco' => [8.5, 'Ocho (8.50) - Desaprobado'],
    'nota desaprobatoria ocho exacta' => [8.0, 'Ocho (8) - Desaprobado'],
    'nota mínima cero' => [0.0, 'Cero (0) - Desaprobado'],
    'valor negativo fuera de escala' => [-1.0, '-1.00 - Desaprobado'],
]);

it('nunca redondea calificaciones desaprobatorias decimales a texto aprobatorio', function (float $nota): void {
    $formateador = new FormateadorAcademicoEspanol;

    $resultado = $formateador->formatearNotaTexto($nota);

    expect($resultado)
        ->toContain('Desaprobado')
        ->not->toContain('Once');
})->with([
    'diez coma cinco' => [10.5],
    'diez coma noventa y nueve' => [10.99],
]);

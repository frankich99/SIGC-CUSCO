<?php

use App\Models\Curso;
use App\Models\Inscripcion;
use App\Services\GeneradorQrSvg;
use App\Services\ServicioCertificado;

it('genera un código QR vectorial SVG válido sin cabecera XML y con el tamaño solicitado', function (): void {
    $generador = new GeneradorQrSvg;

    $svg = $generador->generar('https://sigc.mdsj.gob.pe/certificados/verificar/CERT-2026-UNSAAC-001-0001', 240);

    expect($svg)
        ->toContain('<svg')
        ->toContain('width="240"')
        ->toContain('height="240"')
        ->not->toContain('<?xml');
});

it('enmascara parcialmente el DNI dejando visibles solo los últimos cuatro dígitos', function (string $dni, string $esperado): void {
    $enmascarado = ServicioCertificado::enmascararDni($dni);

    expect($enmascarado)->toBe($esperado);
})->with([
    'DNI estándar de ocho dígitos' => ['71234567', '****4567'],
    'cadena corta de cuatro caracteres' => ['1234', '****'],
    'cadena vacía' => ['', ''],
]);

it('construye el mensaje canónico determinista para la firma criptográfica del certificado', function (): void {
    $curso = new Curso;
    $curso->setRawAttributes([
        'codigo' => 'SIGC-2026-001',
        'horas' => 40,
    ], true);

    $inscripcion = new Inscripcion;
    $inscripcion->setRawAttributes([
        'codigo_certificado' => 'CERT-2026-UNSAAC-001-0009',
        'dni' => '71234567',
        'nombres' => 'ANA',
        'paterno' => 'QUISPE',
        'materno' => 'MAMANI',
        'nota_final' => 18.5,
    ], true);
    $inscripcion->setRelation('curso', $curso);

    $mensaje = ServicioCertificado::mensajeCanonicoFirma($inscripcion);

    expect($mensaje)->toBe('SIGC-UNSAAC|CERT-2026-UNSAAC-001-0009|71234567|ANA QUISPE MAMANI|SIGC-2026-001|40|18.50');
});

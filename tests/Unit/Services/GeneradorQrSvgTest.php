<?php

use App\Services\GeneradorQrSvg;

it('genera un código QR vectorial SVG válido sin cabecera XML usando el tamaño predeterminado de 200 píxeles', function (): void {
    $generador = new GeneradorQrSvg;

    $svg = $generador->generar('https://sigc.mdsj.gob.pe/certificados/verificar/CERT-2026-UNSAAC-001-0001');

    expect($svg)
        ->toContain('<svg')
        ->toContain('width="200"')
        ->toContain('height="200"')
        ->not->toContain('<?xml');
});

it('respeta el tamaño personalizado solicitado al renderizar el código QR SVG', function (int $tamano): void {
    $generador = new GeneradorQrSvg;

    $svg = $generador->generar('https://sigc.mdsj.gob.pe/certificados/verificar/CERT-2026-UNSAAC-001-0002', $tamano);

    expect($svg)
        ->toContain('<svg')
        ->toContain("width=\"{$tamano}\"")
        ->toContain("height=\"{$tamano}\"")
        ->not->toContain('<?xml');
})->with([
    'compacto de 120 píxeles' => [120],
    'estándar de diploma de 240 píxeles' => [240],
    'alta resolución de 320 píxeles' => [320],
]);

it('codifica contenido Unicode sin errores y mantiene el SVG libre de cabecera XML', function (): void {
    $generador = new GeneradorQrSvg;

    $svg = $generador->generar('https://sigc.mdsj.gob.pe/verificar/José-Quispe-Ñandú-Año-2026', 180);

    expect($svg)
        ->toContain('<svg')
        ->toContain('width="180"')
        ->toContain('height="180"')
        ->not->toContain('<?xml');
});

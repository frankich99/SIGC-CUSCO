<?php

use App\Models\ConfiguracionCertificado;

it('resuelve correctamente las URL de almacenamiento público para cada formato de ruta', function (
    ?string $ruta,
    ?string $esperado,
): void {
    $url = ConfiguracionCertificado::urlAlmacenamientoPublico($ruta);

    expect($url)->toBe($esperado);
})->with([
    'valor nulo' => [null, null],
    'cadena vacía' => ['', null],
    'ruta absoluta local en public/images' => ['/images/logo-unsaac.png', '/images/logo-unsaac.png'],
    'URL externa HTTPS' => ['https://cdn.mdsj.gob.pe/firmas/docente.png', 'https://cdn.mdsj.gob.pe/firmas/docente.png'],
    'URL externa HTTP' => ['http://cdn.mdsj.gob.pe/firmas/director.png', 'http://cdn.mdsj.gob.pe/firmas/director.png'],
    'ruta relativa de disco público' => ['certificados/logos/institucional.png', '/storage/certificados/logos/institucional.png'],
]);

it('expone los cuatro atributos derivados de URL usando la resolución de almacenamiento público', function (): void {
    $configuracion = new ConfiguracionCertificado;
    $configuracion->setRawAttributes([
        'ruta_logo' => 'certificados/logo.png',
        'ruta_fondo' => '/images/fondo-diploma.png',
        'ruta_firma_docente' => 'https://cdn.mdsj.gob.pe/firma-docente.png',
        'ruta_firma_director' => null,
    ], true);

    expect($configuracion->url_logo)->toBe('/storage/certificados/logo.png');
    expect($configuracion->url_fondo)->toBe('/images/fondo-diploma.png');
    expect($configuracion->url_firma_docente)->toBe('https://cdn.mdsj.gob.pe/firma-docente.png');
    expect($configuracion->url_firma_director)->toBeNull();
});

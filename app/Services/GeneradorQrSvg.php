<?php

namespace App\Services;

use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class GeneradorQrSvg
{
    /**
     * Renderiza un código QR estándar en formato SVG listo para incrustar en HTML o PDF.
     */
    public function generar(string $contenido, int $tamano = 200): string
    {
        $renderizador = new ImageRenderer(
            new RendererStyle($tamano, 1, null, null, Fill::uniformColor(new Rgb(255, 255, 255), new Rgb(15, 23, 42))),
            new SvgImageBackEnd,
        );

        $escritor = new Writer($renderizador);
        $svg = $escritor->writeString($contenido);

        return (string) preg_replace('/<\?xml.*?\?>/i', '', $svg);
    }
}

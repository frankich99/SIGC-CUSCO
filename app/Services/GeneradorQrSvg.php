<?php

namespace App\Services;

use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Closure;
use Illuminate\Support\Facades\Cache;
use Throwable;

class GeneradorQrSvg
{
    private const MAXIMO_ENTRADAS_MEMORIA = 256;

    /**
     * @var array<string, string>
     */
    private static array $memoria = [];

    /**
     * Renderiza un código QR estándar en formato SVG listo para incrustar en HTML o PDF.
     */
    public function generar(string $contenido, int $tamano = 200): string
    {
        $tamanoNormalizado = max(120, $tamano);
        $clave = sha1("{$tamanoNormalizado}:{$contenido}");

        if (isset(self::$memoria[$clave])) {
            return self::$memoria[$clave];
        }

        $renderizar = fn (): string => $this->renderizarSvg($contenido, $tamanoNormalizado);
        $svg = $this->obtenerDesdeCachePersistente($clave, $renderizar);

        if (count(self::$memoria) >= self::MAXIMO_ENTRADAS_MEMORIA) {
            array_shift(self::$memoria);
        }

        self::$memoria[$clave] = $svg;

        return $svg;
    }

    /**
     * @param  Closure(): string  $renderizar
     */
    private function obtenerDesdeCachePersistente(string $clave, Closure $renderizar): string
    {
        try {
            if (Cache::getFacadeRoot() === null) {
                return $renderizar();
            }

            $claveCache = "qr_svg:v1:{$clave}";
            $cacheado = Cache::get($claveCache);

            if (is_string($cacheado) && $cacheado !== '') {
                return $cacheado;
            }

            $svg = $renderizar();
            Cache::put($claveCache, $svg, now()->addDays(30));

            return $svg;
        } catch (Throwable) {
            return $renderizar();
        }
    }

    private function renderizarSvg(string $contenido, int $tamano): string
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

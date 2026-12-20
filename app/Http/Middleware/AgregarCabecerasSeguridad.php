<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class AgregarCabecerasSeguridad
{
    /**
     * Aplica cabeceras HTTP de endurecimiento (CSP con nonce, Anti-Clickjacking,
     * MIME sniffing, Referrer-Policy, Permissions-Policy) y suprime la divulgación
     * de versión de PHP en todas las respuestas HTTP.
     *
     * @param  Closure(Request): (Response)  $siguiente
     */
    public function handle(Request $solicitud, Closure $siguiente): Response
    {
        $nonce = Vite::useCspNonce();

        /** @var Response $respuesta */
        $respuesta = $siguiente($solicitud);

        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }

        $respuesta->headers->remove('X-Powered-By');
        $respuesta->headers->remove('Server');

        $respuesta->headers->set('Content-Security-Policy', $this->construirPoliticaCsp($nonce));
        $respuesta->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $respuesta->headers->set('X-Content-Type-Options', 'nosniff');
        $respuesta->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $respuesta->headers->set(
            'Permissions-Policy',
            'camera=(), microphone=(), geolocation=(), payment=(), usb=(), clipboard-write=(self)',
        );
        $respuesta->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $respuesta->headers->set('Cross-Origin-Resource-Policy', 'same-origin');

        if ($solicitud->isSecure()) {
            $respuesta->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $respuesta;
    }

    /**
     * Construye la directiva Content-Security-Policy con nonce criptográfico
     * por petición, adaptándose automáticamente a Vite HMR solo en entorno local.
     */
    protected function construirPoliticaCsp(string $nonce): string
    {
        $origenHotHttp = $this->resolverOrigenViteHot();
        $origenHotWs = $origenHotHttp !== null
            ? preg_replace('/^http(s?):\/\//', 'ws$1://', $origenHotHttp)
            : null;

        $fuentesScript = ["'self'", "'nonce-{$nonce}'"];
        $fuentesEstilo = ["'self'", "'nonce-{$nonce}'"];
        $fuentesTipografia = ["'self'", 'data:'];
        $fuentesConexion = ["'self'"];

        if ($origenHotHttp !== null) {
            $fuentesScript[] = $origenHotHttp;
            $fuentesEstilo[] = $origenHotHttp;
            $fuentesTipografia[] = $origenHotHttp;
            $fuentesConexion[] = $origenHotHttp;

            if (is_string($origenHotWs) && $origenHotWs !== '') {
                $fuentesConexion[] = $origenHotWs;
            }
        }

        $directivas = [
            "default-src 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
            "object-src 'none'",
            'script-src '.implode(' ', $fuentesScript),
            'style-src '.implode(' ', $fuentesEstilo),
            "style-src-attr 'unsafe-inline'",
            "img-src 'self' data: blob:",
            'font-src '.implode(' ', $fuentesTipografia),
            'connect-src '.implode(' ', $fuentesConexion),
            "frame-src 'self'",
        ];

        return implode('; ', $directivas);
    }

    /**
     * Retorna el origen del servidor Vite HMR únicamente si está activo en entorno local.
     */
    protected function resolverOrigenViteHot(): ?string
    {
        if (! app()->isLocal() || ! Vite::isRunningHot()) {
            return null;
        }

        $archivoHot = public_path('hot');
        if (! is_file($archivoHot)) {
            return null;
        }

        $urlCruda = trim((string) file_get_contents($archivoHot));
        $partes = parse_url($urlCruda);

        if (! is_array($partes) || ! isset($partes['scheme'], $partes['host'])) {
            return null;
        }

        $esquema = strtolower($partes['scheme']);
        if (! in_array($esquema, ['http', 'https'], true)) {
            return null;
        }

        $puerto = isset($partes['port']) ? ':'.$partes['port'] : '';

        return "{$esquema}://{$partes['host']}{$puerto}";
    }
}

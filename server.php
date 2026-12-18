<?php

declare(strict_types=1);

$directorioPublico = getcwd();
$rutaPublicaReal = is_string($directorioPublico) ? realpath($directorioPublico) : false;

$uri = urldecode(
    (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/'),
);

if ($uri !== '/' && is_string($rutaPublicaReal)) {
    $rutaRelativa = str_replace('/', DIRECTORY_SEPARATOR, $uri);
    $archivoCandidato = realpath($rutaPublicaReal.$rutaRelativa);
    $prefijoPublico = rtrim($rutaPublicaReal, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;

    if (
        is_string($archivoCandidato)
        && is_file($archivoCandidato)
        && str_starts_with(strtolower($archivoCandidato), strtolower($prefijoPublico))
        && ! str_ends_with(strtolower($archivoCandidato), '.php')
    ) {
        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }

        $extension = strtolower(pathinfo($archivoCandidato, PATHINFO_EXTENSION));
        $tiposMime = [
            'css' => 'text/css; charset=UTF-8',
            'js' => 'application/javascript; charset=UTF-8',
            'mjs' => 'application/javascript; charset=UTF-8',
            'json' => 'application/json; charset=UTF-8',
            'map' => 'application/json; charset=UTF-8',
            'svg' => 'image/svg+xml',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            'ico' => 'image/x-icon',
            'woff2' => 'font/woff2',
            'woff' => 'font/woff',
            'ttf' => 'font/ttf',
            'txt' => 'text/plain; charset=UTF-8',
            'xml' => 'application/xml; charset=UTF-8',
            'pdf' => 'application/pdf',
        ];

        $tipoMime = $tiposMime[$extension] ?? (mime_content_type($archivoCandidato) ?: 'application/octet-stream');

        header('Content-Type: '.$tipoMime);
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Cross-Origin-Resource-Policy: same-origin');

        if (str_starts_with($uri, '/build/assets/')) {
            header('Cache-Control: public, max-age=31536000, immutable');
        } else {
            header('Cache-Control: public, max-age=3600');
        }

        $tamano = filesize($archivoCandidato);
        if (is_int($tamano)) {
            header('Content-Length: '.$tamano);
        }

        readfile($archivoCandidato);

        return true;
    }
}

$fechaHora = date('D M j H:i:s Y');
$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$cliente = ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1').':'.($_SERVER['REMOTE_PORT'] ?? '0');

file_put_contents('php://stdout', "[{$fechaHora}] {$cliente} [{$metodo}] URI: {$uri}\n");

require_once $directorioPublico.'/index.php';

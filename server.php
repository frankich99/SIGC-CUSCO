<?php

declare(strict_types=1);

$rutaPublicaReal = realpath(__DIR__.'/public');

if (! is_string($rutaPublicaReal)) {
    http_response_code(500);
    echo 'No se encontró el directorio público de la aplicación.';

    return true;
}

$rutaSolicitada = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$uri = is_string($rutaSolicitada) ? rawurldecode($rutaSolicitada) : '/';

if (str_contains($uri, "\0")) {
    http_response_code(400);

    return true;
}

$nombreBase = basename($uri);
$esArchivoSensible = str_starts_with($nombreBase, '.')
    || strtolower($nombreBase) === 'hot'
    || preg_match('/\.(php[0-9]?|phtml|phar|inc|bak|env|ini|sql|log)$/i', $nombreBase) === 1;

if ($uri !== '/' && ! $esArchivoSensible) {
    $rutaRelativa = str_replace('/', DIRECTORY_SEPARATOR, $uri);
    $archivoCandidato = realpath($rutaPublicaReal.$rutaRelativa);
    $prefijoPublico = rtrim($rutaPublicaReal, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;

    $esWindows = DIRECTORY_SEPARATOR === '\\';
    $dentroDePublic = is_string($archivoCandidato) && ($esWindows
        ? str_starts_with(strtolower($archivoCandidato), strtolower($prefijoPublico))
        : str_starts_with($archivoCandidato, $prefijoPublico));

    if ($dentroDePublic && is_file($archivoCandidato)) {
        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }

        $rutaNormalizada = str_replace('\\', '/', substr($archivoCandidato, strlen($prefijoPublico)));
        $extension = strtolower(pathinfo($archivoCandidato, PATHINFO_EXTENSION));
        $tiposMime = [
            'css' => 'text/css; charset=UTF-8',
            'js' => 'application/javascript; charset=UTF-8',
            'mjs' => 'application/javascript; charset=UTF-8',
            'json' => 'application/json; charset=UTF-8',
            'map' => 'application/json; charset=UTF-8',
            'webmanifest' => 'application/manifest+json; charset=UTF-8',
            'svg' => 'image/svg+xml',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'avif' => 'image/avif',
            'gif' => 'image/gif',
            'ico' => 'image/x-icon',
            'woff2' => 'font/woff2',
            'woff' => 'font/woff',
            'ttf' => 'font/ttf',
            'otf' => 'font/otf',
            'eot' => 'application/vnd.ms-fontobject',
            'txt' => 'text/plain; charset=UTF-8',
            'xml' => 'application/xml; charset=UTF-8',
            'pdf' => 'application/pdf',
            'wasm' => 'application/wasm',
            'mp4' => 'video/mp4',
            'webm' => 'video/webm',
        ];

        $tipoMime = $tiposMime[$extension] ?? (function_exists('mime_content_type') ? (mime_content_type($archivoCandidato) ?: 'application/octet-stream') : 'application/octet-stream');

        header('Content-Type: '.$tipoMime);
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=(), clipboard-write=(self)');
        header('Cross-Origin-Resource-Policy: same-origin');

        if (str_starts_with($rutaNormalizada, 'build/assets/')) {
            header('Cache-Control: public, max-age=31536000, immutable');
        } elseif (str_starts_with($rutaNormalizada, 'storage/')) {
            header('Cache-Control: private, max-age=3600');
        } else {
            header('Cache-Control: public, max-age=3600');
        }

        $tamano = filesize($archivoCandidato);
        if (is_int($tamano)) {
            header('Content-Length: '.$tamano);
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') {
            readfile($archivoCandidato);
        }

        return true;
    }
}

$fechaHora = date('D M j H:i:s Y');
$metodo = preg_replace('/[\x00-\x1F\x7F]/', '', (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$uriLog = preg_replace('/[\x00-\x1F\x7F]/', '', $uri);
$cliente = ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1').':'.($_SERVER['REMOTE_PORT'] ?? '0');

file_put_contents('php://stdout', "[{$fechaHora}] {$cliente} [{$metodo}] URI: {$uriLog}\n");

require_once $rutaPublicaReal.DIRECTORY_SEPARATOR.'index.php';

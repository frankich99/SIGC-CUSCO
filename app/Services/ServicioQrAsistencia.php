<?php

namespace App\Services;

use App\Models\Curso;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

class ServicioQrAsistencia
{
    public function __construct(private readonly GeneradorQrSvg $generadorQr) {}

    /**
     * Construye una URL firmada temporal de 5 minutos y su código QR SVG para asistencia.
     *
     * @return array{url: string, svg: string, expira_en: string}
     */
    public function paraSesion(Curso $curso, int $sesion): array
    {
        $expiraEn = now()->addMinutes(5);
        $url = URL::temporarySignedRoute(
            'asistencia.escanear',
            $expiraEn,
            [
                'curso' => $curso,
                'sesion' => $sesion,
            ],
        );

        return [
            'url' => $url,
            'svg' => $this->generadorQr->generar($url, 300),
            'expira_en' => Carbon::parse($expiraEn)->toIso8601String(),
        ];
    }
}

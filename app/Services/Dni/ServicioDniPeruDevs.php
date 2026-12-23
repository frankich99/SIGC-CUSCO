<?php

namespace App\Services\Dni;

use App\Contracts\ServicioConsultaDni;
use App\DTOs\PersonaDni;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class ServicioDniPeruDevs implements ServicioConsultaDni
{
    protected ?string $ultimoErrorProveedor = null;

    public function __construct(
        protected ?string $claveApi = null,
        protected ?string $urlBase = null,
    ) {
        $claveResuelta = $this->claveApi ?? config('services.perudevs.key');
        $urlBaseResuelta = $this->urlBase ?? (config('services.perudevs.base_url') ?: 'https://api.perudevs.com/api/v1');

        $this->claveApi = is_string($claveResuelta) ? trim($claveResuelta) : null;
        $this->urlBase = rtrim((string) $urlBaseResuelta, '/');
    }

    /**
     * Consulta datos de DNI en la API PeruDevs con validación de formato y caché de 30 días.
     */
    public function buscar(string $dni): ?PersonaDni
    {
        $this->ultimoErrorProveedor = null;
        $dniLimpio = trim($dni);

        if (! preg_match('/^\d{8}$/', $dniLimpio)) {
            return null;
        }

        if (empty($this->claveApi)) {
            Log::warning('La clave de PeruDevs no está configurada en services.perudevs.key.');

            return null;
        }

        $claveCache = "dni:perudevs:{$dniLimpio}";

        /** @var array<string, mixed>|null $datosEnCache */
        $datosEnCache = Cache::get($claveCache);

        if (is_array($datosEnCache) && (! empty($datosEnCache['nombres']) || ! empty($datosEnCache['nombre_completo']))) {
            return PersonaDni::desdePeruDevs($datosEnCache, $dniLimpio);
        }

        $tiempoEspera = max(5, (int) config('services.perudevs.timeout', 15));

        foreach (['/dni/complete', '/dni/simple'] as $indice => $rutaEndpoint) {
            $resultado = $this->consultarEndpoint($rutaEndpoint, $dniLimpio, $tiempoEspera);

            if ($resultado['persona'] !== null) {
                if ($resultado['crudo'] !== null) {
                    Cache::put($claveCache, $resultado['crudo'], now()->addDays(30));
                }

                return $resultado['persona'];
            }

            if ($indice === 0 && $resultado['debeReintentar']) {
                continue;
            }

            break;
        }

        return null;
    }

    /**
     * Devuelve el código del último fallo operativo del proveedor ('sin_fondos' | 'no_disponible'), si ocurrió.
     */
    public function ultimoErrorProveedor(): ?string
    {
        return $this->ultimoErrorProveedor;
    }

    /**
     * @return array{persona: ?PersonaDni, crudo: ?array<string, mixed>, debeReintentar: bool}
     */
    protected function consultarEndpoint(string $rutaEndpoint, string $dniLimpio, int $tiempoEspera): array
    {
        try {
            $respuesta = Http::timeout($tiempoEspera)
                ->acceptJson()
                ->get("{$this->urlBase}{$rutaEndpoint}", [
                    'document' => $dniLimpio,
                    'key' => $this->claveApi,
                ]);

            if (! $respuesta->successful()) {
                $codigoHttp = $respuesta->status();
                Log::warning('Fallo en consulta de DNI PeruDevs.', [
                    'endpoint' => $rutaEndpoint,
                    'estado_http' => $codigoHttp,
                ]);

                if ($codigoHttp === 401 || $codigoHttp === 403 || $codigoHttp >= 500) {
                    $this->ultimoErrorProveedor = 'no_disponible';
                }

                return [
                    'persona' => null,
                    'crudo' => null,
                    'debeReintentar' => $codigoHttp === 404,
                ];
            }

            $datos = $respuesta->json();

            if (! is_array($datos) || empty($datos['estado']) || empty($datos['resultado']) || ! is_array($datos['resultado'])) {
                $mensajeCrudo = is_array($datos) && isset($datos['mensaje']) && is_string($datos['mensaje'])
                    ? trim($datos['mensaje'])
                    : '';

                if ($mensajeCrudo !== '') {
                    $mensajeSeguro = (string) preg_replace('/([?&]key=)[^&\s]+/i', '$1[REDACTED]', $mensajeCrudo);
                    Log::warning('PeruDevs rechazó la consulta de DNI.', [
                        'endpoint' => $rutaEndpoint,
                        'mensaje' => $mensajeSeguro,
                    ]);

                    if (preg_match('/fondos|saldo|cr[eé]dito|cuota/iu', $mensajeSeguro) === 1) {
                        $this->ultimoErrorProveedor = 'sin_fondos';
                    }
                }

                return [
                    'persona' => null,
                    'crudo' => null,
                    'debeReintentar' => false,
                ];
            }

            /** @var array<string, mixed> $resultado */
            $resultado = $datos['resultado'];
            $persona = PersonaDni::desdePeruDevs($resultado, $dniLimpio);

            if ($persona->nombres === '' && $persona->nombreCompleto === '') {
                return [
                    'persona' => null,
                    'crudo' => null,
                    'debeReintentar' => false,
                ];
            }

            return [
                'persona' => $persona,
                'crudo' => [
                    'id' => $persona->dni,
                    'nombres' => $persona->nombres,
                    'apellido_paterno' => $persona->apellidoPaterno,
                    'apellido_materno' => $persona->apellidoMaterno,
                    'nombre_completo' => $persona->nombreCompleto,
                ],
                'debeReintentar' => false,
            ];
        } catch (Throwable $excepcion) {
            $mensajeSeguro = (string) preg_replace('/([?&]key=)[^&\s]+/i', '$1[REDACTED]', $excepcion->getMessage());

            Log::error('Excepción en servicio de consulta DNI PeruDevs.', [
                'endpoint' => $rutaEndpoint,
                'error' => $mensajeSeguro,
            ]);

            $this->ultimoErrorProveedor = 'no_disponible';

            return [
                'persona' => null,
                'crudo' => null,
                'debeReintentar' => false,
            ];
        }
    }
}

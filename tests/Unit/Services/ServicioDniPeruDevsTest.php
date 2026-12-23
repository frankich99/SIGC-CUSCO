<?php

use App\DTOs\PersonaDni;
use App\Services\Dni\ServicioDniPeruDevs;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function (): void {
    Cache::flush();
});

it('devuelve null sin realizar llamadas HTTP cuando el DNI no tiene formato válido', function (string $dniInvalido): void {
    Config::set('services.perudevs.key', 'clave-perudevs-pruebas');
    Http::preventStrayRequests();
    Http::fake();
    $servicio = new ServicioDniPeruDevs;

    $resultado = $servicio->buscar($dniInvalido);

    expect($resultado)->toBeNull();
    Http::assertNothingSent();
})->with([
    'menos de ocho dígitos' => ['1234567'],
    'más de ocho dígitos' => ['123456789'],
    'contiene letras' => ['7123456A'],
    'cadena vacía' => [''],
    'solo espacios' => ['   '],
]);

it('devuelve null sin realizar llamadas HTTP cuando la clave de API no está configurada', function (?string $claveApi): void {
    Config::set('services.perudevs.key', $claveApi);
    Http::preventStrayRequests();
    Http::fake();
    Log::shouldReceive('warning')
        ->once()
        ->with('La clave de PeruDevs no está configurada en services.perudevs.key.');
    $servicio = new ServicioDniPeruDevs;

    $resultado = $servicio->buscar('71234567');

    expect($resultado)->toBeNull();
    Http::assertNothingSent();
})->with([
    'valor nulo' => [null],
    'cadena vacía' => [''],
    'solo espacios' => ['   '],
]);

it('responde desde caché sin emitir solicitudes HTTP cuando el DNI ya fue consultado', function (): void {
    Config::set('services.perudevs.key', 'clave-perudevs-pruebas');
    Http::preventStrayRequests();
    Http::fake();
    Cache::put('dni:perudevs:71234567', [
        'id' => '71234567',
        'nombres' => 'ANA MARIA',
        'apellido_paterno' => 'QUISPE',
        'apellido_materno' => 'MAMANI',
        'nombre_completo' => 'ANA MARIA QUISPE MAMANI',
    ], now()->addHour());
    $servicio = new ServicioDniPeruDevs;

    $persona = $servicio->buscar('71234567');

    expect($persona)->toBeInstanceOf(PersonaDni::class);
    expect($persona?->aArreglo())->toBe([
        'dni' => '71234567',
        'nombres' => 'ANA MARIA',
        'apellido_paterno' => 'QUISPE',
        'apellido_materno' => 'MAMANI',
        'nombre_completo' => 'ANA MARIA QUISPE MAMANI',
    ]);
    Http::assertNothingSent();
});

it('almacena únicamente campos mínimos en caché durante 30 días tras una respuesta exitosa', function (): void {
    $this->freezeTime();
    Config::set('services.perudevs.key', 'clave-perudevs-pruebas');
    Config::set('services.perudevs.base_url', 'https://api.perudevs.com/api/v1');
    Http::preventStrayRequests();
    Http::fake([
        'https://api.perudevs.com/api/v1/dni/complete*' => Http::response([
            'estado' => true,
            'resultado' => [
                'id' => '71234567',
                'nombres' => 'JUAN CARLOS',
                'apellido_paterno' => 'HUAMAN',
                'apellido_materno' => 'ROJAS',
                'nombre_completo' => 'JUAN CARLOS HUAMAN ROJAS',
                'codigo_verificacion' => '9',
                'fecha_nacimiento' => '1995-04-12',
            ],
        ], 200),
    ]);
    $servicio = new ServicioDniPeruDevs;

    $primera = $servicio->buscar('71234567');

    expect($primera?->dni)->toBe('71234567');
    expect(Cache::get('dni:perudevs:71234567'))->toBe([
        'id' => '71234567',
        'nombres' => 'JUAN CARLOS',
        'apellido_paterno' => 'HUAMAN',
        'apellido_materno' => 'ROJAS',
        'nombre_completo' => 'JUAN CARLOS HUAMAN ROJAS',
    ]);
    Http::assertSentCount(1);

    $this->travel(29)->days();
    $this->travel(23)->hours();
    $enCache = $servicio->buscar('71234567');

    expect($enCache?->nombres)->toBe('JUAN CARLOS');
    Http::assertSentCount(1);

    $this->travel(2)->hours();
    expect(Cache::has('dni:perudevs:71234567'))->toBeFalse();

    $trasExpirar = $servicio->buscar('71234567');

    expect($trasExpirar?->nombres)->toBe('JUAN CARLOS');
    Http::assertSentCount(2);
});

it('reintenta en /dni/simple cuando /dni/complete responde HTTP 404', function (): void {
    Config::set('services.perudevs.key', 'clave-perudevs-pruebas');
    Config::set('services.perudevs.base_url', 'https://api.perudevs.com/api/v1');
    Http::preventStrayRequests();
    Http::fake([
        'https://api.perudevs.com/api/v1/dni/complete*' => Http::response(['estado' => false], 404),
        'https://api.perudevs.com/api/v1/dni/simple*' => Http::response([
            'estado' => true,
            'resultado' => [
                'id' => '45678912',
                'nombres' => 'LUIS MIGUEL',
                'apellido_paterno' => 'CCAHUANA',
                'apellido_materno' => 'SALAS',
                'nombre_completo' => 'LUIS MIGUEL CCAHUANA SALAS',
            ],
        ], 200),
    ]);
    $servicio = new ServicioDniPeruDevs;

    $persona = $servicio->buscar('45678912');

    expect($persona?->aArreglo())->toBe([
        'dni' => '45678912',
        'nombres' => 'LUIS MIGUEL',
        'apellido_paterno' => 'CCAHUANA',
        'apellido_materno' => 'SALAS',
        'nombre_completo' => 'LUIS MIGUEL CCAHUANA SALAS',
    ]);
    Http::assertSentCount(2);
    Http::assertSentInOrder([
        fn (Request $solicitud): bool => str_contains($solicitud->url(), '/dni/complete'),
        fn (Request $solicitud): bool => str_contains($solicitud->url(), '/dni/simple'),
    ]);
    expect(Cache::has('dni:perudevs:45678912'))->toBeTrue();
});

it('no reintenta en /dni/simple cuando /dni/complete responde HTTP 403', function (): void {
    Config::set('services.perudevs.key', 'clave-perudevs-pruebas');
    Config::set('services.perudevs.base_url', 'https://api.perudevs.com/api/v1');
    Http::preventStrayRequests();
    Http::fake([
        'https://api.perudevs.com/api/v1/dni/complete*' => Http::response(['mensaje' => 'Forbidden'], 403),
        'https://api.perudevs.com/api/v1/dni/simple*' => Http::response(['estado' => true], 200),
    ]);
    $servicio = new ServicioDniPeruDevs;

    $resultado = $servicio->buscar('71234567');

    expect($resultado)->toBeNull();
    Http::assertSentCount(1);
    Http::assertNotSent(fn (Request $solicitud): bool => str_contains($solicitud->url(), '/dni/simple'));
});

it('detiene la consulta sin reintentar en /dni/simple cuando /dni/complete responde HTTP 500', function (): void {
    Config::set('services.perudevs.key', 'clave-perudevs-pruebas');
    Config::set('services.perudevs.base_url', 'https://api.perudevs.com/api/v1');
    Http::preventStrayRequests();
    Http::fake([
        'https://api.perudevs.com/api/v1/dni/complete*' => Http::response(['mensaje' => 'Server Error'], 500),
        'https://api.perudevs.com/api/v1/dni/simple*' => Http::response(['estado' => true], 200),
    ]);
    $servicio = new ServicioDniPeruDevs;

    $resultado = $servicio->buscar('71234567');

    expect($resultado)->toBeNull();
    Http::assertSentCount(1);
    Http::assertNotSent(fn (Request $solicitud): bool => str_contains($solicitud->url(), '/dni/simple'));
});

it('redacta el parámetro key en el registro de errores cuando ocurre una excepción de red', function (string $mensajeExcepcion, string $esperadoEnLog): void {
    Config::set('services.perudevs.key', 'SECRETO');
    Config::set('services.perudevs.base_url', 'https://api.perudevs.com/api/v1');
    Http::preventStrayRequests();
    $llamadas = 0;
    Http::fake([
        'https://api.perudevs.com/api/v1/dni/complete*' => function () use ($mensajeExcepcion, &$llamadas): void {
            $llamadas++;
            throw new ConnectionException($mensajeExcepcion);
        },
        'https://api.perudevs.com/api/v1/dni/simple*' => function () use (&$llamadas): void {
            $llamadas++;
            throw new RuntimeException('No debe reintentar /dni/simple tras excepción de red.');
        },
    ]);
    Log::shouldReceive('error')
        ->once()
        ->withArgs(function (string $mensaje, array $contexto) use ($esperadoEnLog): bool {
            return $mensaje === 'Excepción en servicio de consulta DNI PeruDevs.'
                && $contexto['endpoint'] === '/dni/complete'
                && $contexto['error'] === $esperadoEnLog
                && ! str_contains($contexto['error'], 'SECRETO');
        });
    $servicio = new ServicioDniPeruDevs;

    $resultado = $servicio->buscar('71234567');

    expect($resultado)->toBeNull();
    expect($llamadas)->toBe(1);
})->with([
    'key al inicio del query string' => [
        'Fallo al conectar a https://api.perudevs.com/api/v1/dni/complete?key=SECRETO&document=71234567',
        'Fallo al conectar a https://api.perudevs.com/api/v1/dni/complete?key=[REDACTED]&document=71234567',
    ],
    'key precedido por ampersand' => [
        'Timeout en https://api.perudevs.com/api/v1/dni/complete?document=71234567&key=SECRETO',
        'Timeout en https://api.perudevs.com/api/v1/dni/complete?document=71234567&key=[REDACTED]',
    ],
]);

it('registra el mensaje de PeruDevs y reporta sin_fondos cuando el proveedor indica saldo agotado', function (): void {
    Config::set('services.perudevs.key', 'clave-perudevs-pruebas');
    Config::set('services.perudevs.base_url', 'https://api.perudevs.com/api/v1');
    Http::preventStrayRequests();
    Http::fake([
        'https://api.perudevs.com/api/v1/dni/complete*' => Http::response([
            'estado' => false,
            'mensaje' => 'No tiene suficientes fondos, ingrese a https://perudevs.com para obtener fondos',
        ], 200),
    ]);
    Log::shouldReceive('warning')
        ->once()
        ->withArgs(fn (string $mensaje, array $contexto): bool => $mensaje === 'PeruDevs rechazó la consulta de DNI.'
            && $contexto['endpoint'] === '/dni/complete'
            && str_contains((string) $contexto['mensaje'], 'fondos'));

    $servicio = new ServicioDniPeruDevs;
    $resultado = $servicio->buscar('74056499');

    expect($resultado)->toBeNull();
    expect($servicio->ultimoErrorProveedor())->toBe('sin_fondos');
});

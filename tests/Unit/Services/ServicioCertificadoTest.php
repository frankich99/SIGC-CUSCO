<?php

use App\Models\Curso;
use App\Models\Inscripcion;
use App\Services\ServicioCertificado;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

uses(TestCase::class);

/**
 * Construye una inscripción en memoria con su curso relacionado sin tocar la base de datos.
 *
 * @param  array<string, mixed>  $atributosInscripcion
 * @param  array<string, mixed>  $atributosCurso
 */
function inscripcionParaCertificado(array $atributosInscripcion = [], array $atributosCurso = []): Inscripcion
{
    $curso = new Curso;
    $curso->setRawAttributes(array_merge([
        'id' => 1,
        'codigo' => 'SIGC-2026-001',
        'titulo' => 'Gestión Pública Municipal',
        'horas' => 40,
    ], $atributosCurso), true);

    $inscripcion = new Inscripcion;
    $inscripcion->setRawAttributes(array_merge([
        'id' => 9,
        'curso_id' => 1,
        'codigo_certificado' => 'CERT-2026-UNSAAC-001-0009',
        'dni' => '71234567',
        'nombres' => 'ANA',
        'paterno' => 'QUISPE',
        'materno' => 'MAMANI',
        'nota_final' => 18.5,
    ], $atributosInscripcion), true);
    $inscripcion->setRelation('curso', $curso);

    return $inscripcion;
}

it('enmascara parcialmente el DNI dejando visibles solo los últimos cuatro dígitos', function (?string $dni, string $esperado): void {
    $enmascarado = ServicioCertificado::enmascararDni($dni);

    expect($enmascarado)->toBe($esperado);
})->with([
    'DNI estándar de ocho dígitos' => ['71234567', '****4567'],
    'DNI con espacios laterales' => [' 71234567 ', '****4567'],
    'cadena corta de cuatro caracteres' => ['1234', '****'],
    'cadena corta de tres caracteres' => ['123', '***'],
    'cadena vacía' => ['', ''],
    'valor nulo' => [null, ''],
]);

it('construye el mensaje canónico determinista para la firma criptográfica del certificado', function (): void {
    $inscripcion = inscripcionParaCertificado();

    $mensaje = ServicioCertificado::mensajeCanonicoFirma($inscripcion);

    expect($mensaje)->toBe('SIGC-UNSAAC|CERT-2026-UNSAAC-001-0009|71234567|ANA QUISPE MAMANI|SIGC-2026-001|40|18.50');
});

it('lanza excepción al intentar firmar un certificado sin nota final', function (): void {
    Config::set('services.sigc.signing_key', 'clave-pruebas-sigc-2026');
    $inscripcion = inscripcionParaCertificado(['nota_final' => null]);

    expect(fn (): string => ServicioCertificado::firmar($inscripcion))
        ->toThrow(InvalidArgumentException::class, 'No se puede firmar un certificado sin calificación vigesimal registrada.');
});

it('lanza excepción al intentar firmar cuando la clave criptográfica está vacía', function (): void {
    Config::set('services.sigc.signing_key', '');
    $inscripcion = inscripcionParaCertificado();

    expect(fn (): string => ServicioCertificado::firmar($inscripcion))
        ->toThrow(RuntimeException::class, 'La clave de firma criptográfica (SIGC_SIGNING_KEY / APP_KEY) no está configurada.');
});

it('genera una firma HMAC-SHA-256 determinista de 64 caracteres hexadecimales', function (): void {
    $clave = 'clave-pruebas-sigc-2026';
    Config::set('services.sigc.signing_key', $clave);
    $inscripcion = inscripcionParaCertificado();
    $esperada = hash_hmac(
        'sha256',
        'SIGC-UNSAAC|CERT-2026-UNSAAC-001-0009|71234567|ANA QUISPE MAMANI|SIGC-2026-001|40|18.50',
        $clave,
    );

    $primeraFirma = ServicioCertificado::firmar($inscripcion);
    $segundaFirma = ServicioCertificado::firmar($inscripcion);

    expect($primeraFirma)
        ->toBe($segundaFirma)
        ->toBe($esperada)
        ->toMatch('/^[0-9a-f]{64}$/');
});

it('valida la firma íntegra y rechaza cualquier alteración en los datos firmados', function (string $escenario, callable $mutar): void {
    Config::set('services.sigc.signing_key', 'clave-pruebas-sigc-2026');
    $inscripcion = inscripcionParaCertificado();
    $inscripcion->hash_certificado = ServicioCertificado::firmar($inscripcion);

    expect(ServicioCertificado::verificarFirma($inscripcion))->toBeTrue();

    $mutar($inscripcion);

    expect(ServicioCertificado::verificarFirma($inscripcion))->toBeFalse();
})->with([
    'nota final alterada' => ['nota', function (Inscripcion $inscripcion): void {
        $inscripcion->nota_final = 19.0;
    }],
    'DNI alterado' => ['dni', function (Inscripcion $inscripcion): void {
        $inscripcion->dni = '79999999';
    }],
    'horas del curso alteradas' => ['horas', function (Inscripcion $inscripcion): void {
        $inscripcion->curso->horas = 60;
    }],
    'código de certificado alterado' => ['codigo', function (Inscripcion $inscripcion): void {
        $inscripcion->codigo_certificado = 'CERT-2026-UNSAAC-001-9999';
    }],
    'hash ausente' => ['sin_hash', function (Inscripcion $inscripcion): void {
        $inscripcion->hash_certificado = '';
    }],
    'código ausente' => ['sin_codigo', function (Inscripcion $inscripcion): void {
        $inscripcion->codigo_certificado = '';
    }],
    'nota final nula' => ['sin_nota', function (Inscripcion $inscripcion): void {
        $inscripcion->nota_final = null;
    }],
]);

it('genera y valida la firma permanente del código QR ignorando mayúsculas y espacios', function (): void {
    Config::set('services.sigc.signing_key', 'clave-pruebas-sigc-2026');
    $inscripcion = inscripcionParaCertificado();
    $inscripcion->hash_certificado = ServicioCertificado::firmar($inscripcion);

    $firmaQr = ServicioCertificado::generarFirmaQr($inscripcion);

    expect($firmaQr)->toMatch('/^[0-9a-f]{32}$/');
    expect(ServicioCertificado::verificarFirmaQr($inscripcion, $firmaQr))->toBeTrue();
    expect(ServicioCertificado::verificarFirmaQr($inscripcion, '  '.strtoupper($firmaQr).'  '))->toBeTrue();
    expect(ServicioCertificado::verificarFirmaQr($inscripcion, str_repeat('0', 32)))->toBeFalse();
    expect(ServicioCertificado::verificarFirmaQr($inscripcion, ''))->toBeFalse();
    expect(ServicioCertificado::verificarFirmaQr($inscripcion, '   '))->toBeFalse();
    expect(ServicioCertificado::verificarFirmaQr($inscripcion, null))->toBeFalse();
});

it('devuelve cadena vacía y rechaza la firma QR cuando faltan el código o el hash del certificado', function (
    ?string $codigo,
    ?string $hash,
): void {
    Config::set('services.sigc.signing_key', 'clave-pruebas-sigc-2026');
    $inscripcion = inscripcionParaCertificado([
        'codigo_certificado' => $codigo,
        'hash_certificado' => $hash,
    ]);

    expect(ServicioCertificado::generarFirmaQr($inscripcion))->toBe('');
    expect(ServicioCertificado::verificarFirmaQr($inscripcion, str_repeat('a', 32)))->toBeFalse();
})->with([
    'sin código de certificado' => [null, 'hash-valido'],
    'sin hash de certificado' => ['CERT-2026-UNSAAC-001-0009', null],
    'ambos vacíos' => ['', ''],
]);

it('lanza excepción al generar firma QR cuando la clave criptográfica no está configurada', function (): void {
    Config::set('services.sigc.signing_key', '');
    $inscripcion = inscripcionParaCertificado([
        'codigo_certificado' => 'CERT-2026-UNSAAC-001-0009',
        'hash_certificado' => str_repeat('a', 64),
    ]);

    expect(fn (): string => ServicioCertificado::generarFirmaQr($inscripcion))
        ->toThrow(RuntimeException::class);
});

it('retorna módulos especializados para cursos de Laravel o Web y genéricos para otras temáticas respetando el mínimo de 4 horas', function (
    string $titulo,
    int $horasCurso,
    string $primerTituloEsperado,
    string $horasModuloEsperadas,
): void {
    $curso = new Curso;
    $curso->setRawAttributes([
        'titulo' => $titulo,
        'horas' => $horasCurso,
    ], true);

    $modulos = ServicioCertificado::obtenerModulosCurso($curso);

    expect($modulos)->toHaveCount(4);
    expect($modulos[0]['numero'])->toBe('MÓDULO I');
    expect($modulos[0]['titulo'])->toBe($primerTituloEsperado);
    expect($modulos[0]['horas'])->toBe($horasModuloEsperadas);
    expect($modulos[3]['numero'])->toBe('MÓDULO IV');
    expect($modulos[3]['horas'])->toBe($horasModuloEsperadas);
})->with([
    'curso de Laravel con 40 horas' => [
        'Desarrollo Avanzado con Laravel',
        40,
        'Arquitectura de Software y Fundamentos de Laravel 13',
        '10 hrs.',
    ],
    'curso Web en minúsculas con piso mínimo de 4 horas' => [
        'arquitectura web institucional',
        8,
        'Arquitectura de Software y Fundamentos de Laravel 13',
        '4 hrs.',
    ],
    'curso genérico con 24 horas' => [
        'Contrataciones del Estado',
        24,
        'Fundamentos Conceptuales y Marco Normativo Institucional',
        '6 hrs.',
    ],
    'curso genérico sin horas declaradas usa respaldo de 40 horas' => [
        'Ética Pública Municipal',
        0,
        'Fundamentos Conceptuales y Marco Normativo Institucional',
        '10 hrs.',
    ],
    'curso genérico corto aplica piso mínimo de 4 horas' => [
        'Taller Breve de Inducción',
        12,
        'Fundamentos Conceptuales y Marco Normativo Institucional',
        '4 hrs.',
    ],
]);

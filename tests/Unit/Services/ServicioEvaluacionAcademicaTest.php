<?php

use App\Enums\EstadoInscripcion;
use App\Models\Curso;
use App\Models\Inscripcion;
use App\Models\RegistroAsistencia;
use App\Services\ServicioEvaluacionAcademica;
use Illuminate\Database\Eloquent\Collection;

/**
 * Construye una instancia de Curso en memoria sin requerir conexión a base de datos.
 *
 * @param  array<string, mixed>  $atributos
 */
function construirCursoEnMemoria(array $atributos = []): Curso
{
    $curso = new Curso;
    $curso->setRawAttributes(array_merge([
        'total_sesiones' => 4,
        'porcentaje_asistencia_minima' => 75,
    ], $atributos), true);

    return $curso;
}

it('calcula el porcentaje de asistencia acotado entre cero y cien por ciento', function (
    int $sesionesAsistidas,
    int $totalSesiones,
    float $esperado,
): void {
    $servicio = new ServicioEvaluacionAcademica;
    $curso = construirCursoEnMemoria(['total_sesiones' => $totalSesiones]);

    $porcentaje = $servicio->calcularPorcentajeAsistencia($sesionesAsistidas, $curso);

    expect($porcentaje)->toBe($esperado);
})->with([
    'tres de cuatro sesiones (75%)' => [3, 4, 75.0],
    'dos de tres sesiones redondeado a un decimal' => [2, 3, 66.7],
    'exceso sobre el máximo acotado a 100%' => [7, 4, 100.0],
    'valor negativo acotado a 0%' => [-2, 4, 0.0],
    'total de sesiones cero usa respaldo de cuatro sesiones' => [2, 0, 50.0],
]);

it('respeta una asistencia mínima configurada en cero por ciento sin reemplazarla por el valor por defecto', function (): void {
    $servicio = new ServicioEvaluacionAcademica;
    $curso = construirCursoEnMemoria(['porcentaje_asistencia_minima' => 0]);

    $requerido = $servicio->porcentajeAsistenciaRequerido($curso);
    $cumple = $servicio->cumpleCriteriosAprobacion($curso, 0.0, 14.0);

    expect($requerido)->toBe(0);
    expect($cumple)->toBeTrue();
});

it('evalúa la matriz institucional de aprobación combinando asistencia mínima y nota vigesimal', function (
    int $sesionesAsistidas,
    ?float $notaFinal,
    bool $aprobadoEsperado,
    EstadoInscripcion $estadoEsperado,
): void {
    $servicio = new ServicioEvaluacionAcademica;
    $curso = construirCursoEnMemoria([
        'total_sesiones' => 4,
        'porcentaje_asistencia_minima' => 75,
    ]);
    $inscripcion = new Inscripcion;
    $inscripcion->setRawAttributes(['nota_final' => $notaFinal], true);

    $evaluacion = $servicio->evaluar($curso, $inscripcion, $sesionesAsistidas);

    expect($evaluacion['aprobado'])->toBe($aprobadoEsperado);
    expect($evaluacion['estado'])->toBe($estadoEsperado);
})->with([
    'aprueba en el umbral exacto (75% y nota 11.00)' => [3, 11.0, true, EstadoInscripcion::Aprobado],
    'aprueba con asistencia completa y nota sobresaliente' => [4, 19.0, true, EstadoInscripcion::Aprobado],
    'reprueba por baja asistencia (50%) aunque tenga nota 20' => [2, 20.0, false, EstadoInscripcion::Reprobado],
    'reprueba por nota insuficiente (10.50) aunque tenga 100% de asistencia' => [4, 10.5, false, EstadoInscripcion::Reprobado],
    'reprueba cuando no tiene calificación registrada' => [4, null, false, EstadoInscripcion::Reprobado],
]);

it('contabiliza únicamente presente y tardanza excluyendo falta, parcial y sin salida', function (): void {
    $servicio = new ServicioEvaluacionAcademica;
    $estados = ['presente', 'tardanza', 'falta', 'parcial', 'sin_salida'];
    $registros = new Collection(array_map(function (string $estado, int $indice): RegistroAsistencia {
        $registro = new RegistroAsistencia;
        $registro->setRawAttributes([
            'numero_sesion' => $indice + 1,
            'estado' => $estado,
        ], true);

        return $registro;
    }, $estados, array_keys($estados)));

    $inscripcion = new Inscripcion;
    $inscripcion->setRelation('registrosAsistencia', $registros);

    $contabilizadas = $servicio->contarRegistrosAsistidos($inscripcion);

    expect($contabilizadas)->toBe(2);
});

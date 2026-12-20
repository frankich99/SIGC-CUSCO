<?php

use App\Enums\EstadoAsistencia;
use App\Enums\EstadoCurso;
use App\Enums\EstadoInscripcion;
use App\Enums\RolUsuario;
use App\Enums\UnidadMunicipal;

it('clasifica correctamente qué estados de asistencia suman para el porcentaje mínimo y expone sus etiquetas', function (
    EstadoAsistencia $estado,
    string $valor,
    string $etiqueta,
    bool $cuenta,
): void {
    expect($estado->value)->toBe($valor);
    expect($estado->etiqueta())->toBe($etiqueta);
    expect($estado->cuentaParaAsistencia())->toBe($cuenta);
})->with([
    'presente' => [EstadoAsistencia::Presente, 'presente', 'Presente', true],
    'tardanza' => [EstadoAsistencia::Tardanza, 'tardanza', 'Tardanza', true],
    'falta' => [EstadoAsistencia::Falta, 'falta', 'Falta', false],
    'parcial' => [EstadoAsistencia::Parcial, 'parcial', 'Asistencia parcial', false],
    'sin salida' => [EstadoAsistencia::SinSalida, 'sin_salida', 'Sin salida', false],
]);

it('expone las listas estáticas oficiales de EstadoAsistencia', function (): void {
    expect(EstadoAsistencia::valoresContabilizados())->toBe(['presente', 'tardanza']);
    expect(EstadoAsistencia::todosLosValores())->toBe(['presente', 'tardanza', 'falta', 'parcial', 'sin_salida']);
});

it('expone valores, etiquetas y clases de insignia diferenciadas para cada EstadoCurso', function (
    EstadoCurso $estado,
    string $valor,
    string $etiqueta,
    string $clasesEsperadas,
): void {
    expect($estado->value)->toBe($valor);
    expect($estado->etiqueta())->toBe($etiqueta);
    expect($estado->clasesInsignia())->toContain($clasesEsperadas);
})->with([
    'abierto' => [EstadoCurso::Abierto, 'abierto', 'Abierto / Convocatoria', 'emerald'],
    'en curso' => [EstadoCurso::EnCurso, 'en_curso', 'En curso', 'blue'],
    'concluido' => [EstadoCurso::Concluido, 'concluido', 'Concluido', 'gray'],
    'cancelado' => [EstadoCurso::Cancelado, 'cancelado', 'Cancelado', 'red'],
]);

it('normaliza las opciones de EstadoCurso para selectores e Inertia', function (): void {
    expect(EstadoCurso::opciones())->toBe([
        ['valor' => 'abierto', 'etiqueta' => 'Abierto / Convocatoria'],
        ['valor' => 'en_curso', 'etiqueta' => 'En curso'],
        ['valor' => 'concluido', 'etiqueta' => 'Concluido'],
        ['valor' => 'cancelado', 'etiqueta' => 'Cancelado'],
    ]);
});

it('determina las etiquetas y vigencia de vacante para cada EstadoInscripcion', function (
    EstadoInscripcion $estado,
    string $valor,
    string $etiqueta,
    bool $activa,
): void {
    expect($estado->value)->toBe($valor);
    expect($estado->etiqueta())->toBe($etiqueta);
    expect($estado->estaActiva())->toBe($activa);
})->with([
    'inscrito' => [EstadoInscripcion::Inscrito, 'inscrito', 'Inscrito', true],
    'en curso' => [EstadoInscripcion::EnCurso, 'en_curso', 'En curso', true],
    'aprobado' => [EstadoInscripcion::Aprobado, 'aprobado', 'Aprobado', true],
    'reprobado' => [EstadoInscripcion::Reprobado, 'reprobado', 'Reprobado', true],
    'cancelado' => [EstadoInscripcion::Cancelado, 'cancelado', 'Cancelado', false],
]);

it('expone los estados en proceso académico de EstadoInscripcion', function (): void {
    expect(EstadoInscripcion::valoresEnProceso())->toBe(['inscrito', 'en_curso']);
});

it('expone valores respaldados y etiquetas en español para cada RolUsuario', function (
    RolUsuario $rol,
    string $valor,
    string $etiqueta,
): void {
    expect($rol->value)->toBe($valor);
    expect($rol->etiqueta())->toBe($etiqueta);
})->with([
    'administrador' => [RolUsuario::Admin, 'admin', 'Administrador'],
    'docente' => [RolUsuario::Docente, 'docente', 'Docente / Instructor'],
    'participante' => [RolUsuario::Participante, 'participante', 'Participante / Alumno'],
]);

it('expone valores y nombres institucionales formales para cada UnidadMunicipal', function (
    UnidadMunicipal $unidad,
    string $valor,
    string $etiqueta,
): void {
    expect($unidad->value)->toBe($valor);
    expect($unidad->etiqueta())->toBe($etiqueta);
})->with([
    'OTI' => [UnidadMunicipal::OTI, 'OTI', 'Oficina de Tecnologías de la Información (OTI)'],
    'RRHH' => [UnidadMunicipal::RRHH, 'RRHH', 'Subgerencia de Recursos Humanos'],
    'SOMA' => [UnidadMunicipal::SOMA, 'SOMA', 'Seguridad, Salud en el Trabajo y Medio Ambiente (SOMA)'],
    'GDUR' => [UnidadMunicipal::GDUR, 'GDUR', 'Gerencia de Desarrollo Urbano y Rural'],
    'GDSH' => [UnidadMunicipal::GDSH, 'GDSH', 'Gerencia de Desarrollo Social y Humano'],
    'GAF' => [UnidadMunicipal::GAF, 'GAF', 'Gerencia de Administración y Finanzas'],
    'GSMA' => [UnidadMunicipal::GSMA, 'GSMA', 'Gerencia de Servicios Municipales y Medio Ambiente'],
    'GDE' => [UnidadMunicipal::GDE, 'GDE', 'Gerencia de Desarrollo Económico'],
    'GAT' => [UnidadMunicipal::GAT, 'GAT', 'Gerencia de Administración Tributaria (Rentas)'],
    'PPM' => [UnidadMunicipal::PPM, 'PPM', 'Procuraduría Pública Municipal'],
    'ALC' => [UnidadMunicipal::ALC, 'ALC', 'Alcaldía y Secretaría General'],
    'EXTERNO' => [UnidadMunicipal::Externo, 'EXTERNO', 'Participante Externo / Empresa / Comunidad'],
]);

it('construye las opciones de UnidadMunicipal con todos los casos y llaves exactas', function (): void {
    $opciones = UnidadMunicipal::opciones();

    expect($opciones)->toHaveCount(12);
    expect($opciones[0])->toBe([
        'valor' => 'OTI',
        'etiqueta' => 'Oficina de Tecnologías de la Información (OTI)',
    ]);
    expect($opciones[11])->toBe([
        'valor' => 'EXTERNO',
        'etiqueta' => 'Participante Externo / Empresa / Comunidad',
    ]);
    foreach ($opciones as $opcion) {
        expect(array_keys($opcion))->toBe(['valor', 'etiqueta']);
    }
});

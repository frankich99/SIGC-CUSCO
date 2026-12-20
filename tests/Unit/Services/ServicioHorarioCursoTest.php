<?php

use App\Enums\EstadoCurso;
use App\Models\Curso;
use App\Services\ServicioHorarioCurso;

/**
 * Construye una instancia de Curso en memoria para pruebas unitarias de horarios.
 *
 * @param  array<string, mixed>  $atributos
 */
function cursoParaHorario(array $atributos = []): Curso
{
    $curso = new Curso;
    $curso->setRawAttributes(array_merge([
        'id' => 10,
        'codigo' => 'SIGC-2026-010',
        'titulo' => 'Gestión Pública y Transformación Digital',
        'nombre_docente' => 'Dra. Elena Quispe',
        'modalidad' => 'presencial',
        'estado' => 'abierto',
        'fecha_inicio' => '2026-10-05',
        'fecha_fin' => '2026-10-14',
        'horas' => 8,
        'total_sesiones' => 4,
        'capacidad' => 30,
    ], $atributos), true);

    return $curso;
}

it('distribuye las sesiones y asigna el bloque horario según la modalidad del curso', function (): void {
    $servicio = new ServicioHorarioCurso;
    $curso = cursoParaHorario([
        'modalidad' => 'virtual',
        'enlace_reunion_virtual' => 'https://meet.mdsj.gob.pe/aula-10',
        'horas' => 8,
        'total_sesiones' => 4,
    ]);

    $horario = $servicio->construirHorarioCurso($curso);

    expect($horario['modalidad'])->toBe('virtual');
    expect($horario['minutos_sesion'])->toBe(120);
    expect($horario['rango_horario'])->toBe('18:30 - 20:30');
    expect($horario['ubicacion'])->toBe('https://meet.mdsj.gob.pe/aula-10');
    expect($horario['sesiones'])->toHaveCount(4);
    expect($horario['sesiones'][0]['fecha'])->toBe('2026-10-05');
    expect($horario['sesiones'][3]['fecha'])->toBe('2026-10-14');
});

it('asigna el enlace virtual como ubicación en modalidad híbrida cuando está presente y usa respaldo institucional si falta', function (): void {
    $servicio = new ServicioHorarioCurso;
    $conEnlace = cursoParaHorario([
        'modalidad' => 'hibrido',
        'enlace_reunion_virtual' => 'https://meet.mdsj.gob.pe/hibrido-10',
    ]);
    $sinEnlace = cursoParaHorario([
        'modalidad' => 'hibrido',
        'enlace_reunion_virtual' => null,
    ]);

    $horarioConEnlace = $servicio->construirHorarioCurso($conEnlace);
    $horarioSinEnlace = $servicio->construirHorarioCurso($sinEnlace);

    expect($horarioConEnlace['rango_horario'])->toBe('15:00 - 17:00');
    expect($horarioConEnlace['ubicacion'])->toBe('https://meet.mdsj.gob.pe/hibrido-10');
    expect($horarioSinEnlace['ubicacion'])->toBe('Auditorio MDSJ / Sala Virtual');
});

it('lanza excepción cuando la fecha de fin es anterior a la fecha de inicio', function (): void {
    $servicio = new ServicioHorarioCurso;
    $cursoInvalido = cursoParaHorario([
        'fecha_inicio' => '2026-10-20',
        'fecha_fin' => '2026-10-10',
    ]);

    expect(fn (): array => $servicio->construirHorarioCurso($cursoInvalido))
        ->toThrow(InvalidArgumentException::class, 'La fecha de fin no puede ser anterior a la fecha de inicio.');
});

it('lanza excepción cuando faltan las fechas obligatorias o las horas y sesiones no son positivas', function (
    array $atributos,
    string $mensajeEsperado,
): void {
    $servicio = new ServicioHorarioCurso;
    $cursoInvalido = cursoParaHorario($atributos);

    expect(fn (): array => $servicio->construirHorarioCurso($cursoInvalido))
        ->toThrow(InvalidArgumentException::class, $mensajeEsperado);
})->with([
    'sin fecha de inicio' => [['fecha_inicio' => null], 'Las fechas de inicio y fin son obligatorias para generar el horario.'],
    'sin fecha de fin' => [['fecha_fin' => null], 'Las fechas de inicio y fin son obligatorias para generar el horario.'],
    'horas en cero' => [['horas' => 0], 'Las horas académicas y el número de sesiones deben ser mayores a cero.'],
    'horas negativas' => [['horas' => -4], 'Las horas académicas y el número de sesiones deben ser mayores a cero.'],
    'sesiones en cero' => [['total_sesiones' => 0], 'Las horas académicas y el número de sesiones deben ser mayores a cero.'],
    'sesiones negativas' => [['total_sesiones' => -2], 'Las horas académicas y el número de sesiones deben ser mayores a cero.'],
]);

it('ignora un filtro de fecha inválido sin fallar y aplica los demás filtros en consultarHorarios', function (): void {
    $servicio = new ServicioHorarioCurso;
    $cursos = [
        cursoParaHorario([
            'id' => 2,
            'codigo' => 'SIGC-2026-002',
            'titulo' => 'Contrataciones Públicas',
            'modalidad' => 'presencial',
            'estado' => 'abierto',
            'fecha_inicio' => '2026-10-12',
            'fecha_fin' => '2026-10-20',
        ]),
        cursoParaHorario([
            'id' => 1,
            'codigo' => 'SIGC-2026-001',
            'titulo' => 'Laravel y Seguridad',
            'modalidad' => 'virtual',
            'estado' => 'en_curso',
            'fecha_inicio' => '2026-10-05',
            'fecha_fin' => '2026-10-10',
        ]),
    ];

    $conFechaInvalida = $servicio->consultarHorarios($cursos, ['fecha' => 'fecha-no-valida']);
    $filtradosPorModalidad = $servicio->consultarHorarios($cursos, [
        'modalidad' => 'virtual',
        'estado' => 'en_curso',
        'fecha' => '2026-10-07',
        'busqueda' => 'seguridad',
    ]);

    expect(array_column($conFechaInvalida, 'codigo'))->toBe(['SIGC-2026-001', 'SIGC-2026-002']);
    expect($filtradosPorModalidad)->toHaveCount(1);
    expect($filtradosPorModalidad[0]['codigo'])->toBe('SIGC-2026-001');
});

it('detecta cruce de horario entre dos cursos activos del mismo docente en la misma franja', function (): void {
    $servicio = new ServicioHorarioCurso;
    $cursoMananaA = cursoParaHorario([
        'id' => 1,
        'docente_id' => 5,
        'modalidad' => 'presencial',
        'fecha_inicio' => '2026-10-05',
        'fecha_fin' => '2026-10-15',
        'estado' => 'abierto',
    ]);
    $cursoMananaB = cursoParaHorario([
        'id' => 2,
        'docente_id' => 5,
        'modalidad' => 'presencial',
        'fecha_inicio' => '2026-10-10',
        'fecha_fin' => '2026-10-20',
        'estado' => 'en_curso',
    ]);

    $hayConflicto = $servicio->tieneConflictoDocente($cursoMananaA, $cursoMananaB);

    expect($hayConflicto)->toBeTrue();
});

it('no reporta conflicto cuando el mismo docente dicta en modalidades con franjas horarias distintas o en cursos concluidos', function (): void {
    $servicio = new ServicioHorarioCurso;
    $cursoPresencialManana = cursoParaHorario([
        'docente_id' => 5,
        'modalidad' => 'presencial',
        'estado' => 'abierto',
    ]);
    $cursoVirtualNoche = cursoParaHorario([
        'docente_id' => 5,
        'modalidad' => 'virtual',
        'estado' => 'abierto',
    ]);
    $cursoConcluido = cursoParaHorario([
        'docente_id' => 5,
        'modalidad' => 'presencial',
        'estado' => 'concluido',
    ]);

    expect($servicio->tieneConflictoDocente($cursoPresencialManana, $cursoVirtualNoche))->toBeFalse();
    expect($servicio->tieneConflictoDocente($cursoPresencialManana, $cursoConcluido))->toBeFalse();
});

it('descarta conflicto cuando falta docente, difiere el docente, el curso está cancelado o las fechas no se superponen', function (
    array $atributosPrimero,
    array $atributosSegundo,
): void {
    $servicio = new ServicioHorarioCurso;
    $primero = cursoParaHorario($atributosPrimero);
    $segundo = cursoParaHorario($atributosSegundo);

    expect($servicio->tieneConflictoDocente($primero, $segundo))->toBeFalse();
})->with([
    'primer curso sin docente' => [['docente_id' => null], ['docente_id' => 5]],
    'segundo curso sin docente' => [['docente_id' => 5], ['docente_id' => null]],
    'docentes distintos' => [['docente_id' => 5], ['docente_id' => 9]],
    'primer curso cancelado como texto' => [['docente_id' => 5, 'estado' => 'cancelado'], ['docente_id' => 5]],
    'segundo curso cancelado como enum' => [['docente_id' => 5], ['docente_id' => 5, 'estado' => EstadoCurso::Cancelado]],
    'rangos de fecha separados' => [
        ['docente_id' => 5, 'fecha_inicio' => '2026-10-01', 'fecha_fin' => '2026-10-05'],
        ['docente_id' => 5, 'fecha_inicio' => '2026-10-06', 'fecha_fin' => '2026-10-12'],
    ],
]);

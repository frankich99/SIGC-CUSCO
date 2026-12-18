<?php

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

it('lanza excepción cuando la fecha de fin es anterior a la fecha de inicio', function (): void {
    $servicio = new ServicioHorarioCurso;
    $cursoInvalido = cursoParaHorario([
        'fecha_inicio' => '2026-10-20',
        'fecha_fin' => '2026-10-10',
    ]);

    expect(fn () => $servicio->construirHorarioCurso($cursoInvalido))
        ->toThrow(InvalidArgumentException::class, 'La fecha de fin no puede ser anterior a la fecha de inicio.');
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

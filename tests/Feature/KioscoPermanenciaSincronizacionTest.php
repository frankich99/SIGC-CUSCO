<?php

use App\Enums\EstadoCurso;
use App\Models\Curso;
use App\Models\Inscripcion;
use App\Models\MarcaAsistencia;
use App\Models\RegistroAsistencia;
use App\Models\Usuario;
use Illuminate\Support\Str;

it('consolida permanencia por lector de DNI en kiosco y actualiza el padrón en vivo de la sesión', function (): void {
    $this->travelTo('2026-10-12 08:30:00');

    $docente = Usuario::factory()->docente()->create();
    $curso = Curso::factory()->for($docente, 'docente')->create([
        'horas' => 8,
        'total_sesiones' => 4,
        'estado' => EstadoCurso::EnCurso,
    ]);
    $inscripcionCompleta = Inscripcion::factory()->for($curso, 'curso')->create([
        'dni' => '71112222',
        'nombres' => 'ROSA',
        'paterno' => 'CONDORI',
        'materno' => 'SALAS',
    ]);
    $inscripcionSinSalida = Inscripcion::factory()->for($curso, 'curso')->create([
        'dni' => '73334444',
        'nombres' => 'JORGE',
        'paterno' => 'APAZA',
        'materno' => 'TTITO',
    ]);

    // 1. Ambos participantes registran marca de entrada en la puerta del auditorio
    $this->actingAs($docente)
        ->postJson(route('cursos.sesiones.marcas', ['curso' => $curso, 'sesion' => 1]), [
            'identificador' => 'I<PER71112222<8<<',
            'tipo' => MarcaAsistencia::TIPO_ENTRADA,
            'origen' => MarcaAsistencia::ORIGEN_LECTOR_DNI,
        ])
        ->assertCreated()
        ->assertJsonPath('resultado', 'ingreso_registrado')
        ->assertJsonPath('participante.dni', '71112222');

    $this->actingAs($docente)
        ->postJson(route('cursos.sesiones.marcas', ['curso' => $curso, 'sesion' => 1]), [
            'identificador' => '73334444',
            'tipo' => MarcaAsistencia::TIPO_ENTRADA,
            'origen' => MarcaAsistencia::ORIGEN_LECTOR_DNI,
        ])
        ->assertCreated();

    // 2. Tras 100 minutos de una sesión de 120 minutos (83.3 % >= 80 %), Rosa registra su salida
    $this->travel(100)->minutes();

    $this->actingAs($docente)
        ->postJson(route('cursos.sesiones.marcas', ['curso' => $curso, 'sesion' => 1]), [
            'identificador' => '71112222',
            'tipo' => MarcaAsistencia::TIPO_SALIDA,
            'origen' => MarcaAsistencia::ORIGEN_LECTOR_DNI,
        ])
        ->assertOk()
        ->assertJsonPath('resultado', 'asistida')
        ->assertJsonPath('permanencia.minutos', 100);

    // 3. Se cierra la sesión: Jorge (que solo marcó entrada) queda en estado sin_salida y luego es justificado
    $this->actingAs($docente)
        ->postJson(route('cursos.sesiones.cerrar', ['curso' => $curso, 'sesion' => 1]))
        ->assertOk()
        ->assertJsonPath('sin_salida', 1);

    $registroSinSalida = RegistroAsistencia::query()
        ->where('inscripcion_id', $inscripcionSinSalida->id)
        ->where('numero_sesion', 1)
        ->firstOrFail();

    expect($registroSinSalida->estado)->toBe('sin_salida');

    $this->actingAs($docente)
        ->postJson(route('cursos.sesiones.justificar', [
            'curso' => $curso,
            'sesion' => 1,
            'inscripcion' => $inscripcionSinSalida,
        ]), [
            'motivo' => 'Comisión oficial de servicio municipal urgente.',
        ])
        ->assertOk()
        ->assertJsonPath('exito', true);

    expect($inscripcionCompleta->refresh()->sesiones_asistidas)->toBe(1);
    expect($inscripcionSinSalida->refresh()->sesiones_asistidas)->toBe(1);

    // 4. Consulta del padrón consolidado de la sesión
    $this->actingAs($docente)
        ->getJson(route('cursos.sesiones.padron', ['curso' => $curso, 'sesion' => 1]))
        ->assertOk()
        ->assertJsonPath('resumen.presentes', 2)
        ->assertJsonPath('resumen.ausentes', 0);
});

it('sincroniza de forma idempotente un lote de marcaciones capturadas sin conexión en el kiosco', function (): void {
    $this->travelTo('2026-10-15 11:00:00');

    $docente = Usuario::factory()->docente()->create();
    $curso = Curso::factory()->for($docente, 'docente')->create([
        'horas' => 4,
        'total_sesiones' => 4,
        'estado' => EstadoCurso::EnCurso,
    ]);
    $inscripcion = Inscripcion::factory()->for($curso, 'curso')->create([
        'dni' => '75556666',
    ]);

    $uuidEntrada = (string) Str::uuid();
    $uuidSalida = (string) Str::uuid();
    $loteOffline = [
        [
            'uuid_cliente' => $uuidSalida,
            'identificador' => '75556666',
            'tipo' => MarcaAsistencia::TIPO_SALIDA,
            'origen' => MarcaAsistencia::ORIGEN_LECTOR_DNI,
            'capturado_en' => '2026-10-15T10:35:00-05:00',
        ],
        [
            'uuid_cliente' => $uuidEntrada,
            'identificador' => '75556666',
            'tipo' => MarcaAsistencia::TIPO_ENTRADA,
            'origen' => MarcaAsistencia::ORIGEN_LECTOR_DNI,
            'capturado_en' => '2026-10-15T09:30:00-05:00',
        ],
    ];

    // El servidor ordena cronológicamente (entrada 09:30 -> salida 10:35 = 65 min >= 80 % de 60 min)
    $this->actingAs($docente)
        ->postJson(route('cursos.sesiones.marcas.sincronizar', ['curso' => $curso, 'sesion' => 1]), [
            'marcas' => $loteOffline,
        ])
        ->assertOk()
        ->assertJsonPath('resultados.0.resultado', 'ingreso_registrado')
        ->assertJsonPath('resultados.1.resultado', 'asistida');

    expect($inscripcion->refresh()->sesiones_asistidas)->toBe(1);

    // Reenvío del mismo lote (reintento de red): responde duplicada sin duplicar filas en BD
    $this->actingAs($docente)
        ->postJson(route('cursos.sesiones.marcas.sincronizar', ['curso' => $curso, 'sesion' => 1]), [
            'marcas' => $loteOffline,
        ])
        ->assertOk()
        ->assertJsonPath('resultados.0.resultado', 'duplicada')
        ->assertJsonPath('resultados.1.resultado', 'duplicada');

    expect(MarcaAsistencia::where('inscripcion_id', $inscripcion->id)->count())->toBe(2);
});

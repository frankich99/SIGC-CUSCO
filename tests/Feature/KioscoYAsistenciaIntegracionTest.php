<?php

use App\Enums\EstadoInscripcion;
use App\Models\Curso;
use App\Models\EscaneoNoInscrito;
use App\Models\Inscripcion;
use App\Models\MarcaAsistencia;
use App\Models\RegistroAsistencia;
use App\Models\Usuario;
use App\Services\ServicioAsistencia;
use App\Services\ServicioPermanenciaAsistencia;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

it('extrae correctamente el DNI desde formatos válidos y rechaza timestamps de 12 dígitos', function (
    string $lecturaCruda,
    ?string $dniEsperado,
): void {
    $servicio = app(ServicioPermanenciaAsistencia::class);

    expect($servicio->extraerDni($lecturaCruda))->toBe($dniEsperado);
})->with([
    'DNI plano de 8 dígitos' => ['70123456', '70123456'],
    'credencial INS en mayúsculas' => ['INS-12-70123456', '70123456'],
    'credencial INS en minúsculas' => ['ins-12-70123456', '70123456'],
    'código de barras MRZ con delimitadores' => ['I<PER70123456<8<<', '70123456'],
    'código con separadores pipe' => ['DNI|70123456|PER', '70123456'],
    'timestamp plano de 12 dígitos' => ['202612201234', null],
    'timestamp embebido entre separadores' => ['TS-202612201234-FIN', null],
    'lectura vacía o con espacios' => ['   ', null],
]);

it('retorna todos los resultados HTTP del kiosco incluyendo los bordes exactos de 80% y 79% de permanencia', function (): void {
    $this->travelTo('2026-10-12 08:00:00');

    $docente = Usuario::factory()->docente()->create();
    $curso = Curso::factory()->for($docente, 'docente')->enCurso()->create([
        'horas' => 8,
        'total_sesiones' => 4,
    ]);
    $otroCurso = Curso::factory()->for($docente, 'docente')->enCurso()->create();

    Inscripcion::factory()->for($curso, 'curso')->create(['dni' => '71111111']);
    Inscripcion::factory()->for($curso, 'curso')->create(['dni' => '72222222']);
    Inscripcion::factory()->for($curso, 'curso')->create(['dni' => '73333333']);
    Inscripcion::factory()->for($otroCurso, 'curso')->create(['dni' => '79999999']);

    // ingreso_registrado (201)
    $this->actingAs($docente)
        ->postJson(route('cursos.sesiones.marcas', ['curso' => $curso, 'sesion' => 1]), [
            'identificador' => '71111111',
            'tipo' => MarcaAsistencia::TIPO_ENTRADA,
            'origen' => MarcaAsistencia::ORIGEN_LECTOR_DNI,
        ])
        ->assertCreated()
        ->assertJsonPath('resultado', ServicioPermanenciaAsistencia::RESULTADO_INGRESO);

    $this->actingAs($docente)
        ->postJson(route('cursos.sesiones.marcas', ['curso' => $curso, 'sesion' => 1]), [
            'identificador' => '72222222',
            'tipo' => MarcaAsistencia::TIPO_ENTRADA,
            'origen' => MarcaAsistencia::ORIGEN_LECTOR_DNI,
        ])
        ->assertCreated()
        ->assertJsonPath('resultado', ServicioPermanenciaAsistencia::RESULTADO_INGRESO);

    // duplicada (409)
    $this->actingAs($docente)
        ->postJson(route('cursos.sesiones.marcas', ['curso' => $curso, 'sesion' => 1]), [
            'identificador' => '71111111',
            'tipo' => MarcaAsistencia::TIPO_ENTRADA,
            'origen' => MarcaAsistencia::ORIGEN_LECTOR_DNI,
        ])
        ->assertStatus(409)
        ->assertJsonPath('resultado', ServicioPermanenciaAsistencia::RESULTADO_DUPLICADA);

    // sin_ingreso (422)
    $this->actingAs($docente)
        ->postJson(route('cursos.sesiones.marcas', ['curso' => $curso, 'sesion' => 1]), [
            'identificador' => '73333333',
            'tipo' => MarcaAsistencia::TIPO_SALIDA,
            'origen' => MarcaAsistencia::ORIGEN_LECTOR_DNI,
        ])
        ->assertUnprocessable()
        ->assertJsonPath('resultado', ServicioPermanenciaAsistencia::RESULTADO_SIN_INGRESO);

    // no_inscrito (422 + crea EscaneoNoInscrito)
    $this->actingAs($docente)
        ->postJson(route('cursos.sesiones.marcas', ['curso' => $curso, 'sesion' => 1]), [
            'identificador' => '79999999',
            'tipo' => MarcaAsistencia::TIPO_ENTRADA,
            'origen' => MarcaAsistencia::ORIGEN_LECTOR_DNI,
        ])
        ->assertUnprocessable()
        ->assertJsonPath('resultado', ServicioPermanenciaAsistencia::RESULTADO_NO_INSCRITO);

    expect(EscaneoNoInscrito::query()
        ->where('curso_id', $curso->id)
        ->where('numero_sesion', 1)
        ->where('dni', '79999999')
        ->exists())->toBeTrue();

    // dni_invalido (422)
    $this->actingAs($docente)
        ->postJson(route('cursos.sesiones.marcas', ['curso' => $curso, 'sesion' => 1]), [
            'identificador' => '202612201234',
            'tipo' => MarcaAsistencia::TIPO_ENTRADA,
            'origen' => MarcaAsistencia::ORIGEN_LECTOR_DNI,
        ])
        ->assertUnprocessable()
        ->assertJsonPath('resultado', ServicioPermanenciaAsistencia::RESULTADO_DNI_INVALIDO);

    // parcial (200) en 95 / 120 min (79.2 % < 80 %)
    $this->travel(95)->minutes();

    $this->actingAs($docente)
        ->postJson(route('cursos.sesiones.marcas', ['curso' => $curso, 'sesion' => 1]), [
            'identificador' => '72222222',
            'tipo' => MarcaAsistencia::TIPO_SALIDA,
            'origen' => MarcaAsistencia::ORIGEN_LECTOR_DNI,
        ])
        ->assertOk()
        ->assertJsonPath('resultado', ServicioPermanenciaAsistencia::RESULTADO_PARCIAL)
        ->assertJsonPath('permanencia.minutos', 95)
        ->assertJsonPath('permanencia.porcentaje', 79.2);

    // asistida (200) en el borde exacto 96 / 120 min (80.0 %)
    $this->travel(1)->minutes();

    $this->actingAs($docente)
        ->postJson(route('cursos.sesiones.marcas', ['curso' => $curso, 'sesion' => 1]), [
            'identificador' => '71111111',
            'tipo' => MarcaAsistencia::TIPO_SALIDA,
            'origen' => MarcaAsistencia::ORIGEN_LECTOR_DNI,
        ])
        ->assertOk()
        ->assertJsonPath('resultado', ServicioPermanenciaAsistencia::RESULTADO_ASISTIDA)
        ->assertJsonPath('permanencia.minutos', 96)
        ->assertJsonPath('permanencia.porcentaje', 80);
});

it('sincroniza marcas offline en orden cronológico, aplica idempotencia, rechaza hora_invalida y valida max:50', function (): void {
    $this->travelTo('2026-10-15 11:00:00');

    $docente = Usuario::factory()->docente()->create();
    $curso = Curso::factory()->for($docente, 'docente')->enCurso()->create([
        'horas' => 4,
        'total_sesiones' => 4,
    ]);
    $inscripcion = Inscripcion::factory()->for($curso, 'curso')->create(['dni' => '75556666']);

    $uuidEntrada = (string) Str::uuid();
    $uuidSalida = (string) Str::uuid();

    $loteDesordenado = [
        [
            'uuid_cliente' => $uuidSalida,
            'identificador' => '75556666',
            'tipo' => MarcaAsistencia::TIPO_SALIDA,
            'origen' => MarcaAsistencia::ORIGEN_LECTOR_DNI,
            'capturado_en' => now()->subMinutes(30)->toIso8601String(),
        ],
        [
            'uuid_cliente' => $uuidEntrada,
            'identificador' => '75556666',
            'tipo' => MarcaAsistencia::TIPO_ENTRADA,
            'origen' => MarcaAsistencia::ORIGEN_LECTOR_DNI,
            'capturado_en' => now()->subMinutes(90)->toIso8601String(),
        ],
    ];

    $this->actingAs($docente)
        ->postJson(route('cursos.sesiones.marcas.sincronizar', ['curso' => $curso, 'sesion' => 1]), [
            'marcas' => $loteDesordenado,
        ])
        ->assertOk()
        ->assertJsonPath('resultados.0.resultado', ServicioPermanenciaAsistencia::RESULTADO_INGRESO)
        ->assertJsonPath('resultados.1.resultado', ServicioPermanenciaAsistencia::RESULTADO_ASISTIDA);

    // Reenvío idempotente con los mismos uuid_cliente
    $this->actingAs($docente)
        ->postJson(route('cursos.sesiones.marcas.sincronizar', ['curso' => $curso, 'sesion' => 1]), [
            'marcas' => $loteDesordenado,
        ])
        ->assertOk()
        ->assertJsonPath('resultados.0.resultado', ServicioPermanenciaAsistencia::RESULTADO_DUPLICADA)
        ->assertJsonPath('resultados.1.resultado', ServicioPermanenciaAsistencia::RESULTADO_DUPLICADA);

    expect(MarcaAsistencia::where('inscripcion_id', $inscripcion->id)->count())->toBe(2);

    // Rechaza marcas con antigüedad > 24 h y marcas en el futuro > 2 min
    $this->actingAs($docente)
        ->postJson(route('cursos.sesiones.marcas.sincronizar', ['curso' => $curso, 'sesion' => 2]), [
            'marcas' => [
                [
                    'uuid_cliente' => (string) Str::uuid(),
                    'identificador' => '75556666',
                    'tipo' => MarcaAsistencia::TIPO_ENTRADA,
                    'capturado_en' => now()->subHours(24)->subMinutes(2)->toIso8601String(),
                ],
                [
                    'uuid_cliente' => (string) Str::uuid(),
                    'identificador' => '75556666',
                    'tipo' => MarcaAsistencia::TIPO_ENTRADA,
                    'capturado_en' => now()->addMinutes(3)->toIso8601String(),
                ],
            ],
        ])
        ->assertOk()
        ->assertJsonPath('resultados.0.resultado', ServicioPermanenciaAsistencia::RESULTADO_HORA_INVALIDA)
        ->assertJsonPath('resultados.1.resultado', ServicioPermanenciaAsistencia::RESULTADO_HORA_INVALIDA);

    expect(MarcaAsistencia::where('inscripcion_id', $inscripcion->id)->count())->toBe(2);

    // Valida máximo de 50 marcaciones por lote
    $loteExcedido = array_map(fn (): array => [
        'uuid_cliente' => (string) Str::uuid(),
        'identificador' => '75556666',
        'tipo' => MarcaAsistencia::TIPO_ENTRADA,
        'capturado_en' => now()->subMinutes(10)->toIso8601String(),
    ], range(1, 51));

    $this->actingAs($docente)
        ->postJson(route('cursos.sesiones.marcas.sincronizar', ['curso' => $curso, 'sesion' => 2]), [
            'marcas' => $loteExcedido,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('marcas');
});

it('no filtra datos personales de otro curso cuando se repite un uuid_cliente entre cursos distintos', function (): void {
    $this->travelTo('2026-10-16 09:30:00');

    $docenteA = Usuario::factory()->docente()->create();
    $docenteB = Usuario::factory()->docente()->create();
    $cursoA = Curso::factory()->for($docenteA, 'docente')->enCurso()->create();
    $cursoB = Curso::factory()->for($docenteB, 'docente')->enCurso()->create();

    Inscripcion::factory()->for($cursoA, 'curso')->create([
        'dni' => '71112233',
        'nombres' => 'MARIA',
        'paterno' => 'SECRETA',
        'materno' => 'PRIVADA',
    ]);

    $uuidCompartido = (string) Str::uuid();

    $this->actingAs($docenteA)
        ->postJson(route('cursos.sesiones.marcas.sincronizar', ['curso' => $cursoA, 'sesion' => 1]), [
            'marcas' => [
                [
                    'uuid_cliente' => $uuidCompartido,
                    'identificador' => '71112233',
                    'tipo' => MarcaAsistencia::TIPO_ENTRADA,
                    'capturado_en' => now()->subMinutes(5)->toIso8601String(),
                ],
            ],
        ])
        ->assertOk()
        ->assertJsonPath('resultados.0.resultado', ServicioPermanenciaAsistencia::RESULTADO_INGRESO);

    $respuesta = $this->actingAs($docenteB)
        ->postJson(route('cursos.sesiones.marcas.sincronizar', ['curso' => $cursoB, 'sesion' => 1]), [
            'marcas' => [
                [
                    'uuid_cliente' => $uuidCompartido,
                    'identificador' => '74445566',
                    'tipo' => MarcaAsistencia::TIPO_ENTRADA,
                    'capturado_en' => now()->subMinutes(2)->toIso8601String(),
                ],
            ],
        ])
        ->assertOk()
        ->assertJsonPath('resultados.0.resultado', ServicioPermanenciaAsistencia::RESULTADO_DUPLICADA)
        ->assertJsonPath('resultados.0.participante', null);

    expect((string) $respuesta->getContent())
        ->not->toContain('MARIA')
        ->not->toContain('SECRETA')
        ->not->toContain('71112233');
});

it('omite cancelados al cerrar sesión, actualiza sin_salida a en_curso y no sobrescribe presente ni falta definitivos', function (): void {
    $this->travelTo('2026-10-20 09:00:00');

    $docente = Usuario::factory()->docente()->create();
    $curso = Curso::factory()->for($docente, 'docente')->enCurso()->create([
        'horas' => 8,
        'total_sesiones' => 4,
    ]);

    $inscripcionCancelada = Inscripcion::factory()->for($curso, 'curso')->create(['dni' => '70000101']);
    $inscripcionSinSalida = Inscripcion::factory()->for($curso, 'curso')->create([
        'dni' => '70000102',
        'estado' => EstadoInscripcion::Inscrito->value,
    ]);
    $inscripcionPresente = Inscripcion::factory()->for($curso, 'curso')->create(['dni' => '70000103']);
    $inscripcionFalta = Inscripcion::factory()->for($curso, 'curso')->create(['dni' => '70000104']);

    RegistroAsistencia::factory()->create([
        'curso_id' => $curso->id,
        'inscripcion_id' => $inscripcionPresente->id,
        'numero_sesion' => 1,
        'estado' => 'presente',
    ]);
    RegistroAsistencia::factory()->create([
        'curso_id' => $curso->id,
        'inscripcion_id' => $inscripcionFalta->id,
        'numero_sesion' => 1,
        'estado' => 'falta',
        'hora_entrada' => null,
    ]);

    foreach (['70000101', '70000102', '70000103', '70000104'] as $dni) {
        $this->actingAs($docente)
            ->postJson(route('cursos.sesiones.marcas', ['curso' => $curso, 'sesion' => 1]), [
                'identificador' => $dni,
                'tipo' => MarcaAsistencia::TIPO_ENTRADA,
                'origen' => MarcaAsistencia::ORIGEN_LECTOR_DNI,
            ])
            ->assertCreated();
    }

    $inscripcionCancelada->update(['estado' => EstadoInscripcion::Cancelado->value]);

    // cerrar omite la inscripción cancelada y solo marca sin_salida a quien no tenía registro previo
    $this->actingAs($docente)
        ->postJson(route('cursos.sesiones.cerrar', ['curso' => $curso, 'sesion' => 1]))
        ->assertOk()
        ->assertJsonPath('sin_salida', 1);

    expect(RegistroAsistencia::where('inscripcion_id', $inscripcionCancelada->id)->exists())->toBeFalse();
    expect(RegistroAsistencia::where('inscripcion_id', $inscripcionSinSalida->id)->value('estado'))->toBe('sin_salida');
    expect($inscripcionSinSalida->refresh()->estado)->toBe(EstadoInscripcion::Inscrito->value);

    // Tras 96/120 min (80 %), la salida actualiza sin_salida -> presente y pasa inscrito -> en_curso
    $this->travel(96)->minutes();

    $this->actingAs($docente)
        ->postJson(route('cursos.sesiones.marcas', ['curso' => $curso, 'sesion' => 1]), [
            'identificador' => '70000102',
            'tipo' => MarcaAsistencia::TIPO_SALIDA,
            'origen' => MarcaAsistencia::ORIGEN_LECTOR_DNI,
        ])
        ->assertOk()
        ->assertJsonPath('resultado', ServicioPermanenciaAsistencia::RESULTADO_ASISTIDA);

    expect(RegistroAsistencia::where('inscripcion_id', $inscripcionSinSalida->id)->value('estado'))->toBe('presente');
    expect($inscripcionSinSalida->refresh()->estado)->toBe(EstadoInscripcion::EnCurso->value);
    expect($inscripcionSinSalida->sesiones_asistidas)->toBe(1);

    // La marca de salida NO sobrescribe registros definitivos presente ni falta
    $this->actingAs($docente)
        ->postJson(route('cursos.sesiones.marcas', ['curso' => $curso, 'sesion' => 1]), [
            'identificador' => '70000103',
            'tipo' => MarcaAsistencia::TIPO_SALIDA,
            'origen' => MarcaAsistencia::ORIGEN_LECTOR_DNI,
        ])
        ->assertOk()
        ->assertJsonPath('resultado', ServicioPermanenciaAsistencia::RESULTADO_ASISTIDA);

    $respuestaFalta = $this->actingAs($docente)
        ->postJson(route('cursos.sesiones.marcas', ['curso' => $curso, 'sesion' => 1]), [
            'identificador' => '70000104',
            'tipo' => MarcaAsistencia::TIPO_SALIDA,
            'origen' => MarcaAsistencia::ORIGEN_LECTOR_DNI,
        ])
        ->assertOk()
        ->assertJsonPath('resultado', ServicioPermanenciaAsistencia::RESULTADO_ASISTIDA);

    expect((string) $respuestaFalta->json('mensaje'))->toContain('no se sobrescribió');
    expect(RegistroAsistencia::where('inscripcion_id', $inscripcionPresente->id)->value('estado'))->toBe('presente');
    expect(RegistroAsistencia::where('inscripcion_id', $inscripcionFalta->id)->value('estado'))->toBe('falta');
});

it('valida las restricciones de justificar y deja registro de auditoría en el log institucional', function (): void {
    $this->travelTo('2026-10-21 15:00:00');
    Log::spy();

    $docente = Usuario::factory()->docente()->create();
    $curso = Curso::factory()->for($docente, 'docente')->enCurso()->create();

    $cancelada = Inscripcion::factory()->for($curso, 'curso')->cancelado()->create();
    $conFalta = Inscripcion::factory()->for($curso, 'curso')->create();
    $sinSalida = Inscripcion::factory()->for($curso, 'curso')->create();

    RegistroAsistencia::factory()->create([
        'curso_id' => $curso->id,
        'inscripcion_id' => $conFalta->id,
        'numero_sesion' => 1,
        'estado' => 'falta',
    ]);
    $registroSinSalida = RegistroAsistencia::factory()->create([
        'curso_id' => $curso->id,
        'inscripcion_id' => $sinSalida->id,
        'numero_sesion' => 1,
        'estado' => 'sin_salida',
    ]);

    // Rechaza cancelada
    $this->actingAs($docente)
        ->postJson(route('cursos.sesiones.justificar', ['curso' => $curso, 'sesion' => 1, 'inscripcion' => $cancelada]), [
            'motivo' => 'Motivo válido de comisión oficial.',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('inscripcion');

    // Rechaza sesión que no está en estado sin_salida
    $this->actingAs($docente)
        ->postJson(route('cursos.sesiones.justificar', ['curso' => $curso, 'sesion' => 1, 'inscripcion' => $conFalta]), [
            'motivo' => 'Motivo válido de comisión oficial.',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('motivo');

    // Rechaza motivo menor a 5 caracteres
    $this->actingAs($docente)
        ->postJson(route('cursos.sesiones.justificar', ['curso' => $curso, 'sesion' => 1, 'inscripcion' => $sinSalida]), [
            'motivo' => 'abcd',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('motivo');

    // Justificación válida registra auditoría y actualiza el contador
    $motivoValido = 'Retiro por atención de emergencia municipal.';

    $this->actingAs($docente)
        ->postJson(route('cursos.sesiones.justificar', ['curso' => $curso, 'sesion' => 1, 'inscripcion' => $sinSalida]), [
            'motivo' => $motivoValido,
        ])
        ->assertOk()
        ->assertJsonPath('exito', true)
        ->assertJsonPath('justificado_en', now()->toIso8601String());

    $registroSinSalida->refresh();
    expect($registroSinSalida->estado)->toBe('presente');
    expect($registroSinSalida->justificacion)->toBe($motivoValido);
    expect($registroSinSalida->justificado_por)->toBe($docente->id);
    expect($registroSinSalida->justificado_en?->equalTo(now()))->toBeTrue();
    expect($sinSalida->refresh()->sesiones_asistidas)->toBe(1);

    Log::shouldHaveReceived('info')
        ->once()
        ->withArgs(function (string $mensaje, array $contexto) use ($curso, $sinSalida, $docente, $motivoValido): bool {
            return str_contains($mensaje, 'justificación')
                && ($contexto['curso_id'] ?? null) === $curso->id
                && ($contexto['inscripcion_id'] ?? null) === $sinSalida->id
                && ($contexto['numero_sesion'] ?? null) === 1
                && ($contexto['motivo'] ?? null) === $motivoValido
                && ($contexto['justificado_por'] ?? null) === $docente->id
                && ! empty($contexto['justificado_en']);
        });
});

it('gestiona respuestas JSON/redirect, parámetro de sesión no numérico y permanencia en ControladorAcademicoCurso', function (): void {
    $this->travelTo('2026-10-22 10:00:00');

    $docente = Usuario::factory()->docente()->create();
    $curso = Curso::factory()->for($docente, 'docente')->enCurso()->create([
        'total_sesiones' => 4,
    ]);
    Inscripcion::factory()->for($curso, 'curso')->create(['dni' => '76667777']);

    // Sesión no numérica retorna 404 (no 500)
    $this->actingAs($docente)
        ->postJson("/cursos/{$curso->id}/sesiones/abc/asistencia", [
            'identificador' => '76667777',
        ])
        ->assertNotFound();

    // JSON: no encontrado (404)
    $this->actingAs($docente)
        ->postJson(route('cursos.sesiones.asistencia', ['curso' => $curso, 'sesion' => 1]), [
            'identificador' => '79998888',
        ])
        ->assertNotFound()
        ->assertJsonPath('exito', false);

    // Redirect: no encontrado (error de validación en identificador)
    $this->actingAs($docente)
        ->post(route('cursos.sesiones.asistencia', ['curso' => $curso, 'sesion' => 1]), [
            'identificador' => '79998888',
        ])
        ->assertSessionHasErrors('identificador');

    // JSON: éxito y luego duplicado (422)
    $this->actingAs($docente)
        ->postJson(route('cursos.sesiones.asistencia', ['curso' => $curso, 'sesion' => 1]), [
            'identificador' => '76667777',
        ])
        ->assertOk()
        ->assertJsonPath('exito', true);

    $this->actingAs($docente)
        ->postJson(route('cursos.sesiones.asistencia', ['curso' => $curso, 'sesion' => 1]), [
            'identificador' => '76667777',
        ])
        ->assertUnprocessable()
        ->assertJsonPath('ya_registrado', true);

    // Redirect: éxito y luego duplicado (flash error)
    $this->actingAs($docente)
        ->post(route('cursos.sesiones.asistencia', ['curso' => $curso, 'sesion' => 2]), [
            'identificador' => '76667777',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->actingAs($docente)
        ->post(route('cursos.sesiones.asistencia', ['curso' => $curso, 'sesion' => 2]), [
            'identificador' => '76667777',
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    // registrarPermanenciaAuditorio: rechaza salida sin entrada y responde duplicada en segunda entrada
    $this->actingAs($docente)
        ->postJson(route('cursos.asistencia.permanencia', $curso), [
            'codigo' => '76667777',
            'numero_sesion' => 3,
            'accion' => 'salida',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('accion');

    $this->actingAs($docente)
        ->postJson(route('cursos.asistencia.permanencia', $curso), [
            'codigo' => '76667777',
            'numero_sesion' => 3,
            'accion' => 'entrada',
        ])
        ->assertOk()
        ->assertJsonPath('accion_realizada', 'entrada');

    $this->actingAs($docente)
        ->postJson(route('cursos.asistencia.permanencia', $curso), [
            'codigo' => '76667777',
            'numero_sesion' => 3,
            'accion' => 'entrada',
        ])
        ->assertOk()
        ->assertJsonPath('accion_realizada', 'duplicada');
});

it('preserva registrado_en válido al sincronizar asistencias offline en ControladorAcademicoCurso', function (): void {
    $this->travelTo('2026-10-25 12:00:00');

    $docente = Usuario::factory()->docente()->create();
    $curso = Curso::factory()->for($docente, 'docente')->enCurso()->create(['total_sesiones' => 4]);
    $inscripcion = Inscripcion::factory()->for($curso, 'curso')->create(['dni' => '77778888']);
    $marcaLocal = now()->subDays(2)->startOfMinute();

    $this->actingAs($docente)
        ->postJson(route('cursos.asistencia.sincronizar', $curso), [
            'elementos' => [
                [
                    'identificador' => '77778888',
                    'numero_sesion' => 1,
                    'estado' => 'presente',
                    'registrado_en' => $marcaLocal->toIso8601String(),
                ],
            ],
        ])
        ->assertOk()
        ->assertJsonPath('sincronizadas', 1)
        ->assertJsonPath('omitidas', 0);

    $registro = RegistroAsistencia::query()
        ->where('inscripcion_id', $inscripcion->id)
        ->where('numero_sesion', 1)
        ->firstOrFail();

    expect($registro->registrado_en?->equalTo($marcaLocal))->toBeTrue();
});

it('aplica reglas de ServicioAsistencia para cancelados, faltas y registrarSiguiente cuando no hay sesiones libres', function (): void {
    $servicio = app(ServicioAsistencia::class);
    $curso = Curso::factory()->enCurso()->create(['total_sesiones' => 2]);
    $cancelada = Inscripcion::factory()->for($curso, 'curso')->cancelado()->create();
    $activa = Inscripcion::factory()->for($curso, 'curso')->create([
        'estado' => EstadoInscripcion::Inscrito->value,
        'sesiones_asistidas' => 0,
    ]);

    expect(fn () => $servicio->registrar($curso, $cancelada, 1, 'presente', 'manual'))
        ->toThrow(ValidationException::class);

    // Registrar falta deja hora_entrada = null y conserva estado inscrito
    $registroFalta = $servicio->registrar($curso, $activa, 1, 'falta', 'manual');
    expect($registroFalta)->not->toBeNull();
    expect($registroFalta?->hora_entrada)->toBeNull();
    expect($activa->refresh()->estado)->toBe(EstadoInscripcion::Inscrito->value);
    expect($activa->sesiones_asistidas)->toBe(0);

    // Intento duplicado en la misma sesión retorna null sin sobrescribir
    expect($servicio->registrar($curso, $activa, 1, 'presente', 'manual'))->toBeNull();

    // registrarSiguiente llena la sesión 2 y devuelve null cuando todas están ocupadas
    $siguiente = $servicio->registrarSiguiente($activa, 'presente', 'manual');
    expect($siguiente?->numero_sesion)->toBe(2);
    expect($servicio->registrarSiguiente($activa, 'presente', 'manual'))->toBeNull();
});

it('restringe el acceso a enlaces QR firmados en ControladorEscaneoAsistencia al titular activo y firma vigente', function (): void {
    $this->travelTo('2026-10-26 10:00:00');

    $curso = Curso::factory()->enCurso()->create(['total_sesiones' => 4]);
    $dueno = Usuario::factory()->create(['dni' => '70112244']);
    $noInscrito = Usuario::factory()->create(['dni' => '70556677']);
    $usuarioCancelado = Usuario::factory()->create(['dni' => '70889900']);
    $usuarioMismoDniSinVinculo = Usuario::factory()->create(['dni' => '70991122']);

    $inscripcionDueno = Inscripcion::factory()->for($curso, 'curso')->create([
        'usuario_id' => $dueno->id,
        'dni' => '70112244',
        'estado' => EstadoInscripcion::Inscrito->value,
    ]);
    Inscripcion::factory()->for($curso, 'curso')->cancelado()->create([
        'usuario_id' => $usuarioCancelado->id,
        'dni' => '70889900',
    ]);
    Inscripcion::factory()->for($curso, 'curso')->create([
        'usuario_id' => null,
        'dni' => '70991122',
        'estado' => EstadoInscripcion::Inscrito->value,
    ]);

    $urlMostrar = URL::temporarySignedRoute('asistencia.escanear', now()->addMinutes(5), [
        'curso' => $curso,
        'sesion' => 1,
    ]);
    $urlGuardar = URL::temporarySignedRoute('asistencia.escanear.guardar', now()->addMinutes(5), [
        'curso' => $curso,
        'sesion' => 1,
    ]);

    // Titular inscrito con firma válida puede visualizar y registrar su asistencia
    $this->actingAs($dueno)->get($urlMostrar)->assertOk();
    $this->actingAs($dueno)
        ->post($urlGuardar)
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->assertDatabaseHas('registros_asistencia', [
        'curso_id' => $curso->id,
        'inscripcion_id' => $inscripcionDueno->id,
        'numero_sesion' => 1,
        'metodo' => 'qr_proyeccion',
    ]);

    // No inscrito, cancelado y distinto usuario con mismo DNI sin vínculo reciben 403
    $this->actingAs($noInscrito)->get($urlMostrar)->assertForbidden();
    $this->actingAs($usuarioCancelado)->get($urlMostrar)->assertForbidden();
    $this->actingAs($usuarioMismoDniSinVinculo)->get($urlMostrar)->assertForbidden();

    // Firma alterada recibe 403
    $this->actingAs($dueno)->get($urlMostrar.'tampered')->assertForbidden();

    // Firma expirada recibe 403
    $this->travel(6)->minutes();
    $this->actingAs($dueno)->get($urlMostrar)->assertForbidden();
});

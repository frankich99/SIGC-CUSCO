<?php

namespace App\Services;

use App\Enums\EstadoInscripcion;
use App\Models\Curso;
use App\Models\Inscripcion;
use App\Models\MarcaAsistencia;
use App\Models\RegistroAsistencia;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ServicioAsistencia
{
    /**
     * Registra un evento de asistencia serializando escrituras concurrentes.
     *
     * @param  array{
     *     hora_entrada?: CarbonInterface|null,
     *     hora_salida?: CarbonInterface|null,
     *     minutos_presente?: int|null,
     *     minutos_asistidos?: int|null
     * }  $atributosExtra
     */
    public function registrar(
        Curso $curso,
        Inscripcion $inscripcion,
        int $sesion,
        string $estado,
        string $metodo,
        int|string|null $registradoPor = null,
        ?CarbonInterface $registradoEn = null,
        array $atributosExtra = [],
    ): ?RegistroAsistencia {
        return DB::transaction(function () use ($curso, $inscripcion, $sesion, $estado, $metodo, $registradoPor, $registradoEn, $atributosExtra): ?RegistroAsistencia {
            $cursoBloqueado = Curso::query()
                ->whereKey($curso->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $inscripcionBloqueada = Inscripcion::query()
                ->whereKey($inscripcion->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $this->verificarRegistrable($cursoBloqueado, $inscripcionBloqueada, $sesion, $estado);

            return $this->crearRegistro(
                $cursoBloqueado,
                $inscripcionBloqueada,
                $sesion,
                $estado,
                $metodo,
                $registradoPor,
                $registradoEn,
                $atributosExtra,
            );
        });
    }

    /**
     * Registra de forma atómica la siguiente sesión pendiente de un participante.
     */
    public function registrarSiguiente(
        Inscripcion $inscripcion,
        string $estado = 'presente',
        string $metodo = 'manual',
        int|string|null $registradoPor = null,
    ): ?RegistroAsistencia {
        return DB::transaction(function () use ($inscripcion, $estado, $metodo, $registradoPor): ?RegistroAsistencia {
            $inscripcionBloqueada = Inscripcion::query()
                ->whereKey($inscripcion->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $cursoBloqueado = Curso::query()
                ->whereKey($inscripcionBloqueada->curso_id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->verificarCursoAbierto($cursoBloqueado);

            $totalSesiones = $this->totalSesiones($cursoBloqueado);
            $sesionesRegistradas = RegistroAsistencia::query()
                ->where('inscripcion_id', $inscripcionBloqueada->getKey())
                ->pluck('numero_sesion')
                ->map(fn ($numero): int => (int) $numero)
                ->all();
            $siguienteSesion = collect(range(1, $totalSesiones))
                ->first(fn (int $sesion): bool => ! in_array($sesion, $sesionesRegistradas, true));

            if ($siguienteSesion === null) {
                return null;
            }

            $this->verificarRegistrable($cursoBloqueado, $inscripcionBloqueada, $siguienteSesion, $estado);

            return $this->crearRegistro(
                $cursoBloqueado,
                $inscripcionBloqueada,
                $siguienteSesion,
                $estado,
                $metodo,
                $registradoPor,
                now(),
            );
        });
    }

    /**
     * Registra o actualiza permanencia (entrada / salida) en auditorio.
     *
     * @param  'entrada'|'salida'|'auto'  $accion
     * @return array{registro: RegistroAsistencia, accion_realizada: string, minutos: int}
     */
    public function registrarPermanencia(
        Curso $curso,
        Inscripcion $inscripcion,
        int $sesion,
        string $accion = 'auto',
        string $metodo = 'escaner_dni_auditorio',
        int|string|null $registradoPor = null,
        ?CarbonInterface $instante = null,
    ): array {
        return DB::transaction(function () use ($curso, $inscripcion, $sesion, $accion, $metodo, $registradoPor, $instante): array {
            $cursoBloqueado = Curso::query()->whereKey($curso->getKey())->lockForUpdate()->firstOrFail();
            $inscripcionBloqueada = Inscripcion::query()->whereKey($inscripcion->getKey())->lockForUpdate()->firstOrFail();

            $this->verificarRegistrable($cursoBloqueado, $inscripcionBloqueada, $sesion, 'presente');

            /** @var RegistroAsistencia|null $registro */
            $registro = RegistroAsistencia::query()
                ->where('inscripcion_id', $inscripcionBloqueada->getKey())
                ->where('numero_sesion', $sesion)
                ->lockForUpdate()
                ->first();

            /** @var MarcaAsistencia|null $marcaEntradaExistente */
            $marcaEntradaExistente = MarcaAsistencia::query()
                ->where('inscripcion_id', $inscripcionBloqueada->getKey())
                ->where('numero_sesion', $sesion)
                ->where('tipo', MarcaAsistencia::TIPO_ENTRADA)
                ->lockForUpdate()
                ->first();

            $ahora = $instante ? Carbon::instance($instante) : Carbon::now();
            $horaEntradaBase = $registro->hora_entrada ?? $marcaEntradaExistente?->marcado_en;
            $accionEfectiva = $accion;

            if ($accion === 'auto') {
                $accionEfectiva = $horaEntradaBase === null ? 'entrada' : 'salida';
            }

            if (! $registro) {
                if ($accionEfectiva === 'salida') {
                    if ($marcaEntradaExistente === null) {
                        throw ValidationException::withMessages([
                            'accion' => 'No registra marca de ingreso en esta sesión. Registre primero el ingreso.',
                        ]);
                    }

                    $minutos = (int) max(0, floor($marcaEntradaExistente->marcado_en->diffInSeconds($ahora, false) / 60));
                    $minutosEsperados = $cursoBloqueado->minutosProgramadosPorSesion();
                    $porcentaje = round(min(100, ($minutos / $minutosEsperados) * 100), 1);

                    $registro = RegistroAsistencia::create([
                        'curso_id' => $cursoBloqueado->getKey(),
                        'inscripcion_id' => $inscripcionBloqueada->getKey(),
                        'numero_sesion' => $sesion,
                        'estado' => $porcentaje >= ServicioPermanenciaAsistencia::PORCENTAJE_PERMANENCIA_MINIMA
                            ? 'presente'
                            : 'parcial',
                        'metodo' => $metodo,
                        'hora_entrada' => $marcaEntradaExistente->marcado_en,
                        'hora_salida' => $ahora,
                        'minutos_asistidos' => $minutos,
                        'minutos_presente' => $minutos,
                        'registrado_en' => $ahora,
                        'registrado_por' => $registradoPor !== null ? (int) $registradoPor : null,
                    ]);
                } elseif ($marcaEntradaExistente !== null) {
                    $registroVirtual = new RegistroAsistencia([
                        'curso_id' => $cursoBloqueado->getKey(),
                        'inscripcion_id' => $inscripcionBloqueada->getKey(),
                        'numero_sesion' => $sesion,
                        'hora_entrada' => $marcaEntradaExistente->marcado_en,
                        'hora_salida' => null,
                        'minutos_asistidos' => 0,
                    ]);

                    return [
                        'registro' => $registroVirtual,
                        'accion_realizada' => 'duplicada',
                        'minutos' => 0,
                    ];
                } else {
                    $registro = RegistroAsistencia::create([
                        'curso_id' => $cursoBloqueado->getKey(),
                        'inscripcion_id' => $inscripcionBloqueada->getKey(),
                        'numero_sesion' => $sesion,
                        'estado' => 'sin_salida',
                        'metodo' => $metodo,
                        'hora_entrada' => $ahora,
                        'hora_salida' => null,
                        'minutos_asistidos' => 0,
                        'minutos_presente' => null,
                        'registrado_en' => $ahora,
                        'registrado_por' => $registradoPor !== null ? (int) $registradoPor : null,
                    ]);
                }
            } else {
                if ($accionEfectiva === 'entrada') {
                    if ($registro->hora_entrada !== null || $marcaEntradaExistente !== null) {
                        return [
                            'registro' => $registro,
                            'accion_realizada' => 'duplicada',
                            'minutos' => (int) $registro->minutos_asistidos,
                        ];
                    }

                    $registro->hora_entrada = $ahora;
                } else {
                    if ($registro->hora_salida !== null) {
                        return [
                            'registro' => $registro,
                            'accion_realizada' => 'duplicada',
                            'minutos' => (int) $registro->minutos_asistidos,
                        ];
                    }

                    if ($registro->hora_entrada === null) {
                        if ($marcaEntradaExistente === null) {
                            throw ValidationException::withMessages([
                                'accion' => 'No registra marca de ingreso en esta sesión. Registre primero el ingreso.',
                            ]);
                        }

                        $registro->hora_entrada = $marcaEntradaExistente->marcado_en;
                    }

                    if ($registro->estado !== 'sin_salida') {
                        return [
                            'registro' => $registro,
                            'accion_realizada' => 'duplicada',
                            'minutos' => (int) $registro->minutos_asistidos,
                        ];
                    }

                    $registro->hora_salida = $ahora;
                }

                if ($registro->hora_salida !== null) {
                    $minutos = (int) max(0, floor($registro->hora_entrada->diffInSeconds($registro->hora_salida, false) / 60));
                    $minutosEsperados = $cursoBloqueado->minutosProgramadosPorSesion();
                    $porcentaje = round(min(100, ($minutos / $minutosEsperados) * 100), 1);

                    $registro->minutos_asistidos = $minutos;
                    $registro->minutos_presente = $minutos;
                    $registro->estado = $porcentaje >= ServicioPermanenciaAsistencia::PORCENTAJE_PERMANENCIA_MINIMA
                        ? 'presente'
                        : 'parcial';
                }

                $registro->metodo = $metodo;
                $registro->registrado_en = $ahora;
                $registro->save();
            }

            $tipoMarca = $accionEfectiva === 'entrada' ? MarcaAsistencia::TIPO_ENTRADA : MarcaAsistencia::TIPO_SALIDA;
            MarcaAsistencia::firstOrCreate(
                [
                    'inscripcion_id' => $inscripcionBloqueada->getKey(),
                    'numero_sesion' => $sesion,
                    'tipo' => $tipoMarca,
                ],
                [
                    'curso_id' => $cursoBloqueado->getKey(),
                    'origen' => MarcaAsistencia::ORIGEN_LECTOR_DNI,
                    'marcado_en' => $ahora,
                    'registrado_por' => $registradoPor !== null ? (int) $registradoPor : null,
                ],
            );

            $inscripcionBloqueada->update([
                'sesiones_asistidas' => $this->recalcular($inscripcionBloqueada),
                'estado' => $inscripcionBloqueada->estado === EstadoInscripcion::Inscrito->value
                    ? EstadoInscripcion::EnCurso->value
                    : $inscripcionBloqueada->estado,
            ]);

            return [
                'registro' => $registro,
                'accion_realizada' => $accionEfectiva,
                'minutos' => (int) $registro->minutos_asistidos,
            ];
        });
    }

    /**
     * Recalcula el contador de sesiones asistidas desde la tabla registros_asistencia.
     */
    public function recalcular(Inscripcion $inscripcion): int
    {
        return RegistroAsistencia::query()
            ->where('inscripcion_id', $inscripcion->getKey())
            ->whereIn('estado', RegistroAsistencia::ESTADOS_CONTABILIZADOS)
            ->count();
    }

    /**
     * Impide alteraciones de asistencia cuando el acta oficial está cerrada.
     */
    public function verificarCursoAbierto(Curso $curso): void
    {
        if ($curso->actaEstaCerrada()) {
            throw ValidationException::withMessages([
                'curso' => 'El acta oficial está cerrada. Reabra el acta antes de modificar asistencias.',
            ]);
        }
    }

    private function verificarRegistrable(Curso $curso, Inscripcion $inscripcion, int $sesion, string $estado): void
    {
        $this->verificarCursoAbierto($curso);

        if ($inscripcion->curso_id !== $curso->getKey()) {
            throw ValidationException::withMessages([
                'inscripcion' => 'La inscripción no pertenece a esta capacitación.',
            ]);
        }

        if ($inscripcion->estado === EstadoInscripcion::Cancelado->value) {
            throw ValidationException::withMessages([
                'inscripcion' => 'No se puede registrar asistencia para una inscripción cancelada.',
            ]);
        }

        if ($sesion < 1 || $sesion > $this->totalSesiones($curso)) {
            throw ValidationException::withMessages([
                'sesion' => "El número de sesión debe estar entre 1 y {$this->totalSesiones($curso)}.",
            ]);
        }

        if (! in_array($estado, RegistroAsistencia::ESTADOS, true)) {
            throw ValidationException::withMessages([
                'estado' => 'El estado de asistencia no es válido.',
            ]);
        }
    }

    /**
     * @param  array{
     *     hora_entrada?: CarbonInterface|null,
     *     hora_salida?: CarbonInterface|null,
     *     minutos_presente?: int|null,
     *     minutos_asistidos?: int|null
     * }  $atributosExtra
     */
    private function crearRegistro(
        Curso $curso,
        Inscripcion $inscripcion,
        int $sesion,
        string $estado,
        string $metodo,
        int|string|null $registradoPor,
        ?CarbonInterface $registradoEn,
        array $atributosExtra = [],
    ): ?RegistroAsistencia {
        $yaRegistrado = RegistroAsistencia::query()
            ->where('inscripcion_id', $inscripcion->getKey())
            ->where('numero_sesion', $sesion)
            ->lockForUpdate()
            ->exists();

        if ($yaRegistrado) {
            return null;
        }

        $ahora = $registradoEn ?? now();
        $horaEntrada = array_key_exists('hora_entrada', $atributosExtra)
            ? $atributosExtra['hora_entrada']
            : ($estado === 'falta' ? null : $ahora);
        $horaSalida = $atributosExtra['hora_salida'] ?? null;
        $minutosAsistidos = isset($atributosExtra['minutos_asistidos'])
            ? (int) $atributosExtra['minutos_asistidos']
            : 0;

        $registro = RegistroAsistencia::create([
            'curso_id' => $curso->getKey(),
            'inscripcion_id' => $inscripcion->getKey(),
            'numero_sesion' => $sesion,
            'estado' => $estado,
            'metodo' => $metodo,
            'hora_entrada' => $horaEntrada,
            'hora_salida' => $horaSalida,
            'minutos_asistidos' => $minutosAsistidos,
            'registrado_en' => $ahora,
            'registrado_por' => $registradoPor !== null ? (int) $registradoPor : null,
            'minutos_presente' => $atributosExtra['minutos_presente'] ?? null,
        ]);

        $esContabilizable = in_array($estado, RegistroAsistencia::ESTADOS_CONTABILIZADOS, true);
        $inscripcion->update([
            'sesiones_asistidas' => $this->recalcular($inscripcion),
            'estado' => ($esContabilizable && $inscripcion->estado === EstadoInscripcion::Inscrito->value)
                ? EstadoInscripcion::EnCurso->value
                : $inscripcion->estado,
        ]);

        return $registro;
    }

    private function totalSesiones(Curso $curso): int
    {
        return max(1, (int) ($curso->total_sesiones ?: 4));
    }
}

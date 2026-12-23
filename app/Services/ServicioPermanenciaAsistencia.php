<?php

namespace App\Services;

use App\Enums\EstadoInscripcion;
use App\Models\Curso;
use App\Models\EscaneoNoInscrito;
use App\Models\Inscripcion;
use App\Models\MarcaAsistencia;
use App\Models\RegistroAsistencia;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ServicioPermanenciaAsistencia
{
    public const PORCENTAJE_PERMANENCIA_MINIMA = 80;

    public const RESULTADO_INGRESO = 'ingreso_registrado';

    public const RESULTADO_ASISTIDA = 'asistida';

    public const RESULTADO_PARCIAL = 'parcial';

    public const RESULTADO_DUPLICADA = 'duplicada';

    public const RESULTADO_SIN_INGRESO = 'sin_ingreso';

    public const RESULTADO_NO_INSCRITO = 'no_inscrito';

    public const RESULTADO_DNI_INVALIDO = 'dni_invalido';

    public const RESULTADO_HORA_INVALIDA = 'hora_invalida';

    public const MAXIMO_LOTE_SINCRONIZACION = 50;

    public const TOLERANCIA_RELOJ_MINUTOS = 2;

    public const ANTIGUEDAD_MAXIMA_HORAS = 24;

    public function __construct(private readonly ServicioAsistencia $servicioAsistencia) {}

    public function duracionSesionMinutos(Curso $curso): int
    {
        return $curso->minutosProgramadosPorSesion();
    }

    /**
     * Extrae los 8 dígitos del DNI desde la lectura de una pistola lectora de códigos de barras.
     */
    public function extraerDni(string $lecturaCruda): ?string
    {
        $limpia = trim($lecturaCruda);

        if ($limpia === '') {
            return null;
        }

        if (preg_match('/^\d{8}$/', $limpia) === 1) {
            return $limpia;
        }

        if (preg_match('/^INS-\d+-(\d{8})$/i', $limpia, $coincidencias) === 1) {
            return $coincidencias[1];
        }

        // Lecturas PDF417/MRZ o pistolas con delimitadores no numéricos: exige token aislado de 8 dígitos.
        if (preg_match('/(?<!\d)(\d{8})(?!\d)/', $limpia, $coincidencias) === 1) {
            return $coincidencias[1];
        }

        return null;
    }

    /**
     * Registra una marca de ingreso o salida en el kiosco.
     *
     * @return array{
     *     resultado: string,
     *     mensaje: string,
     *     primera_marca: bool,
     *     participante: array{id: int, dni: string, nombre_completo: string}|null,
     *     marcado_en: string|null,
     *     permanencia: array{minutos: int, porcentaje: float, porcentaje_requerido: int, duracion_minutos: int}|null
     * }
     */
    public function registrarMarca(
        Curso $curso,
        int $sesion,
        string $identificadorCrudo,
        string $tipo,
        string $origen,
        ?int $registradoPor = null,
        ?CarbonInterface $instante = null,
        ?string $uuidCliente = null,
    ): array {
        $this->verificarSesion($curso, $sesion);
        $this->servicioAsistencia->verificarCursoAbierto($curso);

        $instante ??= now();
        $dni = $this->extraerDni($identificadorCrudo);

        if ($dni === null) {
            return $this->construirRespuesta(self::RESULTADO_DNI_INVALIDO, 'La lectura no contiene un DNI válido de 8 dígitos. Vuelva a escanear.');
        }

        return DB::transaction(function () use ($curso, $sesion, $dni, $tipo, $origen, $registradoPor, $instante, $uuidCliente): array {
            $cursoBloqueado = Curso::query()->whereKey($curso->getKey())->lockForUpdate()->firstOrFail();
            $this->servicioAsistencia->verificarCursoAbierto($cursoBloqueado);

            if ($uuidCliente !== null) {
                $sincronizada = MarcaAsistencia::query()->where('uuid_cliente', $uuidCliente)->with('inscripcion')->first();

                if ($sincronizada) {
                    $participanteDuplicado = $sincronizada->curso_id === $cursoBloqueado->id
                        ? [
                            'id' => $sincronizada->inscripcion->id,
                            'dni' => $sincronizada->inscripcion->dni,
                            'nombre_completo' => $sincronizada->inscripcion->nombre_completo,
                        ]
                        : null;

                    return $this->construirRespuesta(
                        self::RESULTADO_DUPLICADA,
                        'Marcación ya sincronizada.',
                        $participanteDuplicado,
                        $sincronizada->marcado_en,
                    );
                }

                if (EscaneoNoInscrito::query()->where('uuid_cliente', $uuidCliente)->exists()) {
                    return $this->construirRespuesta(self::RESULTADO_NO_INSCRITO, 'Esta lectura ya figura en la lista «No inscritos».');
                }
            }

            $inscripcion = Inscripcion::query()
                ->where('curso_id', $curso->id)
                ->where('dni', $dni)
                ->where('estado', '!=', 'cancelado')
                ->lockForUpdate()
                ->first();

            if (! $inscripcion) {
                $motivo = Inscripcion::query()->where('dni', $dni)->where('estado', '!=', 'cancelado')->exists()
                    ? 'Inscrito en otra capacitación, no en esta sesión.'
                    : 'DNI no inscrito en esta capacitación.';

                EscaneoNoInscrito::create([
                    'curso_id' => $curso->id,
                    'numero_sesion' => $sesion,
                    'dni' => $dni,
                    'tipo' => $tipo,
                    'motivo' => $motivo,
                    'escaneado_en' => $instante,
                    'registrado_por' => $registradoPor,
                    'uuid_cliente' => $uuidCliente,
                ]);

                return $this->construirRespuesta(self::RESULTADO_NO_INSCRITO, "{$motivo} Se agregó a la lista «No inscritos».");
            }

            $participante = [
                'id' => $inscripcion->id,
                'dni' => $inscripcion->dni,
                'nombre_completo' => $inscripcion->nombre_completo,
            ];

            $marcas = MarcaAsistencia::query()
                ->where('inscripcion_id', $inscripcion->id)
                ->where('numero_sesion', $sesion)
                ->get()
                ->keyBy('tipo');

            if ($marcas->has($tipo)) {
                return $this->construirRespuesta(self::RESULTADO_DUPLICADA, 'Marca ya registrada.', $participante, $marcas->get($tipo)?->marcado_en);
            }

            $marcaEntrada = $marcas->get(MarcaAsistencia::TIPO_ENTRADA);

            if ($tipo === MarcaAsistencia::TIPO_SALIDA && ! $marcaEntrada) {
                return $this->construirRespuesta(self::RESULTADO_SIN_INGRESO, 'No registra marca de ingreso en esta sesión. Registre primero el ingreso.', $participante);
            }

            $primeraMarca = ! MarcaAsistencia::query()->where('inscripcion_id', $inscripcion->id)->exists();

            MarcaAsistencia::create([
                'curso_id' => $curso->id,
                'inscripcion_id' => $inscripcion->id,
                'numero_sesion' => $sesion,
                'tipo' => $tipo,
                'origen' => $origen,
                'marcado_en' => $instante,
                'registrado_por' => $registradoPor,
                'uuid_cliente' => $uuidCliente,
            ]);

            if ($tipo === MarcaAsistencia::TIPO_ENTRADA) {
                return $this->construirRespuesta(self::RESULTADO_INGRESO, "Ingreso registrado: {$inscripcion->nombre_completo}.", $participante, $instante, null, $primeraMarca);
            }

            /** @var MarcaAsistencia $marcaEntrada */
            $duracion = $this->duracionSesionMinutos($curso);
            $minutos = (int) max(0, floor($marcaEntrada->marcado_en->diffInSeconds($instante, false) / 60));
            $porcentaje = round(min(100, ($minutos / $duracion) * 100), 1);
            $asistida = $porcentaje >= self::PORCENTAJE_PERMANENCIA_MINIMA;
            $permanencia = [
                'minutos' => $minutos,
                'porcentaje' => $porcentaje,
                'porcentaje_requerido' => self::PORCENTAJE_PERMANENCIA_MINIMA,
                'duracion_minutos' => $duracion,
            ];

            /** @var RegistroAsistencia|null $registroExistente */
            $registroExistente = RegistroAsistencia::query()
                ->where('inscripcion_id', $inscripcion->getKey())
                ->where('numero_sesion', $sesion)
                ->lockForUpdate()
                ->first();

            $estadoDestino = $asistida ? 'presente' : 'parcial';

            if ($registroExistente === null) {
                $registro = $this->servicioAsistencia->registrar(
                    $curso,
                    $inscripcion,
                    $sesion,
                    $estadoDestino,
                    $this->metodoPorOrigen($origen),
                    $registradoPor,
                    $instante,
                    [
                        'hora_entrada' => $marcaEntrada->marcado_en,
                        'hora_salida' => Carbon::instance($instante),
                        'minutos_presente' => $minutos,
                        'minutos_asistidos' => $minutos,
                    ],
                );
                $actualizoExistente = $registro !== null;
            } elseif ($registroExistente->estado === 'sin_salida') {
                $registroExistente->update([
                    'estado' => $estadoDestino,
                    'metodo' => $this->metodoPorOrigen($origen),
                    'minutos_presente' => $minutos,
                    'minutos_asistidos' => $minutos,
                    'hora_entrada' => $registroExistente->hora_entrada ?? $marcaEntrada->marcado_en,
                    'hora_salida' => Carbon::instance($instante),
                    'registrado_en' => Carbon::instance($instante),
                    'registrado_por' => $registradoPor,
                ]);
                $inscripcion->update([
                    'sesiones_asistidas' => $this->servicioAsistencia->recalcular($inscripcion),
                    'estado' => ($asistida && $inscripcion->estado === EstadoInscripcion::Inscrito->value)
                        ? EstadoInscripcion::EnCurso->value
                        : $inscripcion->estado,
                ]);
                $actualizoExistente = true;
            } else {
                $actualizoExistente = false;
            }

            $mensaje = $asistida
                ? "Salida registrada: {$inscripcion->nombre_completo}. Sesión asistida ({$minutos} min, {$porcentaje} %)."
                : "Salida registrada: {$inscripcion->nombre_completo}. Asistencia parcial: {$minutos} min ({$porcentaje} %), se exige ".self::PORCENTAJE_PERMANENCIA_MINIMA.' %.';

            if (! $actualizoExistente) {
                $mensaje .= ' La sesión ya tenía un registro definitivo y no se sobrescribió.';
            }

            return $this->construirRespuesta(
                $asistida ? self::RESULTADO_ASISTIDA : self::RESULTADO_PARCIAL,
                $mensaje,
                $participante,
                $instante,
                $permanencia,
                $primeraMarca,
            );
        });
    }

    /**
     * Sincroniza un lote de marcaciones guardadas sin conexión en IndexedDB.
     *
     * @param  list<array{uuid_cliente: string, identificador: string, tipo: string, origen?: string|null, capturado_en: string}>  $elementos
     * @return list<array<string, mixed>>
     */
    public function sincronizarMarcas(Curso $curso, int $sesion, array $elementos, ?int $registradoPor = null): array
    {
        $this->verificarSesion($curso, $sesion);
        $this->servicioAsistencia->verificarCursoAbierto($curso);

        $ahora = now();
        $maximoPermitido = $ahora->copy()->addMinutes(self::TOLERANCIA_RELOJ_MINUTOS);
        $minimoPermitido = $ahora->copy()->subHours(self::ANTIGUEDAD_MAXIMA_HORAS);

        $cola = array_map(fn (array $elemento): array => [
            'elemento' => $elemento,
            'instante' => Carbon::parse($elemento['capturado_en'])->setTimezone($ahora->getTimezone()),
        ], $elementos);

        usort(
            $cola,
            fn (array $a, array $b): int => [$a['instante']->getTimestamp(), $a['elemento']['tipo'] === MarcaAsistencia::TIPO_ENTRADA ? 0 : 1]
                <=> [$b['instante']->getTimestamp(), $b['elemento']['tipo'] === MarcaAsistencia::TIPO_ENTRADA ? 0 : 1],
        );

        $resultados = [];

        foreach ($cola as ['elemento' => $elemento, 'instante' => $instante]) {
            if ($instante->greaterThan($maximoPermitido) || $instante->lessThan($minimoPermitido)) {
                $resultados[] = ['uuid_cliente' => $elemento['uuid_cliente']] + $this->construirRespuesta(
                    self::RESULTADO_HORA_INVALIDA,
                    'La hora de la marcación ('.$instante->format('d/m/Y H:i').') está fuera del rango permitido de '.self::ANTIGUEDAD_MAXIMA_HORAS.' horas.',
                );

                continue;
            }

            $resultados[] = ['uuid_cliente' => $elemento['uuid_cliente']] + $this->registrarMarca(
                $curso,
                $sesion,
                $elemento['identificador'],
                $elemento['tipo'],
                $elemento['origen'] ?? MarcaAsistencia::ORIGEN_LECTOR_DNI,
                $registradoPor,
                $instante,
                $elemento['uuid_cliente'],
            );
        }

        return $resultados;
    }

    /**
     * Cierra el control de permanencia de una sesión marcando como sin_salida a quienes solo registraron ingreso.
     */
    public function cerrarSesion(Curso $curso, int $sesion, ?int $cerradoPor = null): int
    {
        $this->verificarSesion($curso, $sesion);
        $this->servicioAsistencia->verificarCursoAbierto($curso);

        $entradasSinSalida = MarcaAsistencia::query()
            ->where('curso_id', $curso->id)
            ->where('numero_sesion', $sesion)
            ->where('tipo', MarcaAsistencia::TIPO_ENTRADA)
            ->whereNotExists(function ($consulta): void {
                $consulta->select(DB::raw(1))
                    ->from('marcas_asistencia as salidas')
                    ->whereColumn('salidas.inscripcion_id', 'marcas_asistencia.inscripcion_id')
                    ->whereColumn('salidas.numero_sesion', 'marcas_asistencia.numero_sesion')
                    ->where('salidas.tipo', MarcaAsistencia::TIPO_SALIDA);
            })
            ->with('inscripcion')
            ->get();

        $contador = 0;

        foreach ($entradasSinSalida as $entrada) {
            if ($entrada->inscripcion->estado === 'cancelado') {
                continue;
            }

            $registro = $this->servicioAsistencia->registrar(
                $curso,
                $entrada->inscripcion,
                $sesion,
                'sin_salida',
                $this->metodoPorOrigen($entrada->origen),
                $cerradoPor,
                now(),
                [
                    'hora_entrada' => $entrada->marcado_en,
                    'hora_salida' => null,
                    'minutos_presente' => 0,
                    'minutos_asistidos' => 0,
                ],
            );

            if ($registro !== null) {
                $contador++;
            }
        }

        return $contador;
    }

    /**
     * Justifica una sesión en estado sin_salida dejando auditoría de motivo, usuario y hora.
     */
    public function justificar(Curso $curso, Inscripcion $inscripcion, int $sesion, string $motivo, int $justificadoPor): RegistroAsistencia
    {
        $this->verificarSesion($curso, $sesion);
        $this->servicioAsistencia->verificarCursoAbierto($curso);

        if ($inscripcion->curso_id !== $curso->id) {
            throw ValidationException::withMessages([
                'inscripcion' => 'La inscripción no pertenece a esta capacitación.',
            ]);
        }

        if ($inscripcion->estado === EstadoInscripcion::Cancelado->value) {
            throw ValidationException::withMessages([
                'inscripcion' => 'No se puede justificar asistencia de una inscripción cancelada.',
            ]);
        }

        return DB::transaction(function () use ($curso, $inscripcion, $sesion, $motivo, $justificadoPor): RegistroAsistencia {
            $cursoBloqueado = Curso::query()->whereKey($curso->getKey())->lockForUpdate()->firstOrFail();
            $this->servicioAsistencia->verificarCursoAbierto($cursoBloqueado);

            $registro = RegistroAsistencia::query()
                ->where('inscripcion_id', $inscripcion->id)
                ->where('numero_sesion', $sesion)
                ->lockForUpdate()
                ->first();

            if (! $registro || $registro->estado !== 'sin_salida') {
                throw ValidationException::withMessages([
                    'motivo' => 'Solo se puede justificar una sesión en estado «Sin salida».',
                ]);
            }

            $registro->update([
                'estado' => 'presente',
                'justificacion' => $motivo,
                'justificado_por' => $justificadoPor,
                'justificado_en' => now(),
            ]);

            $inscripcion->update([
                'sesiones_asistidas' => $this->servicioAsistencia->recalcular($inscripcion),
                'estado' => $inscripcion->estado === EstadoInscripcion::Inscrito->value
                    ? EstadoInscripcion::EnCurso->value
                    : $inscripcion->estado,
            ]);

            Log::info('Bitácora de asistencia: justificación de sesión sin salida', [
                'curso_id' => $curso->id,
                'inscripcion_id' => $inscripcion->id,
                'numero_sesion' => $sesion,
                'motivo' => $motivo,
                'justificado_por' => $justificadoPor,
                'justificado_en' => $registro->justificado_en?->toIso8601String(),
            ]);

            return $registro;
        });
    }

    /**
     * Obtiene el padrón en vivo de la sesión.
     *
     * @return array<string, mixed>
     */
    public function padronSesion(Curso $curso, int $sesion): array
    {
        $this->verificarSesion($curso, $sesion);

        $inscripciones = $curso->inscripciones()
            ->where('estado', '!=', 'cancelado')
            ->with([
                'registrosAsistencia' => fn ($consulta) => $consulta->where('numero_sesion', $sesion),
                'marcasAsistencia' => fn ($consulta) => $consulta->where('numero_sesion', $sesion),
            ])
            ->orderBy('paterno')
            ->orderBy('materno')
            ->orderBy('nombres')
            ->get();

        $participantes = $inscripciones->map(function (Inscripcion $inscripcion): array {
            /** @var RegistroAsistencia|null $registro */
            $registro = $inscripcion->registrosAsistencia->first();
            $entrada = $inscripcion->marcasAsistencia->firstWhere('tipo', MarcaAsistencia::TIPO_ENTRADA);
            $salida = $inscripcion->marcasAsistencia->firstWhere('tipo', MarcaAsistencia::TIPO_SALIDA);

            $situacion = match (true) {
                $registro !== null => $registro->estado,
                $entrada !== null => 'en_sala',
                default => 'ausente',
            };

            return [
                'id' => $inscripcion->id,
                'dni' => $inscripcion->dni,
                'nombre_completo' => $inscripcion->nombre_completo,
                'situacion' => $situacion,
                'registrado_en' => $registro?->registrado_en?->toIso8601String(),
                'metodo' => $registro?->metodo,
                'minutos_presente' => $registro?->minutos_presente,
                'justificacion' => $registro?->justificacion,
                'justificado_en' => $registro?->justificado_en?->toIso8601String(),
                'entrada_en' => $entrada?->marcado_en->toIso8601String(),
                'origen_entrada' => $entrada?->origen,
                'salida_en' => $salida?->marcado_en->toIso8601String(),
                'origen_salida' => $salida?->origen,
            ];
        })->values();

        $noInscritos = EscaneoNoInscrito::query()
            ->where('curso_id', $curso->id)
            ->where('numero_sesion', $sesion)
            ->latest('escaneado_en')
            ->get()
            ->map(fn (EscaneoNoInscrito $escaneo): array => [
                'id' => $escaneo->id,
                'dni' => $escaneo->dni,
                'tipo' => $escaneo->tipo,
                'motivo' => $escaneo->motivo,
                'escaneado_en' => $escaneo->escaneado_en->toIso8601String(),
            ])
            ->values();

        $contarPor = fn (array $estados): int => $participantes->whereIn('situacion', $estados)->count();

        return [
            'sesion' => $sesion,
            'duracion_minutos' => $this->duracionSesionMinutos($curso),
            'porcentaje_requerido' => self::PORCENTAJE_PERMANENCIA_MINIMA,
            'acta_cerrada' => $curso->actaEstaCerrada(),
            'resumen' => [
                'total' => $participantes->count(),
                'presentes' => $contarPor(RegistroAsistencia::ESTADOS_CONTABILIZADOS),
                'en_sala' => $contarPor(['en_sala']),
                'parciales' => $contarPor(['parcial']),
                'sin_salida' => $contarPor(['sin_salida']),
                'ausentes' => $contarPor(['ausente', 'falta']),
                'no_inscritos' => $noInscritos->count(),
            ],
            'participantes' => $participantes,
            'no_inscritos' => $noInscritos,
        ];
    }

    /**
     * @param  array{id: int, dni: string, nombre_completo: string}|null  $participante
     * @param  array{minutos: int, porcentaje: float, porcentaje_requerido: int, duracion_minutos: int}|null  $permanencia
     * @return array{
     *     resultado: string,
     *     mensaje: string,
     *     primera_marca: bool,
     *     participante: array{id: int, dni: string, nombre_completo: string}|null,
     *     marcado_en: string|null,
     *     permanencia: array{minutos: int, porcentaje: float, porcentaje_requerido: int, duracion_minutos: int}|null
     * }
     */
    private function construirRespuesta(
        string $resultado,
        string $mensaje,
        ?array $participante = null,
        ?CarbonInterface $marcadoEn = null,
        ?array $permanencia = null,
        bool $primeraMarca = false,
    ): array {
        return [
            'resultado' => $resultado,
            'mensaje' => $mensaje,
            'primera_marca' => $primeraMarca,
            'participante' => $participante,
            'marcado_en' => $marcadoEn?->toIso8601String(),
            'permanencia' => $permanencia,
        ];
    }

    private function metodoPorOrigen(string $origen): string
    {
        return match ($origen) {
            MarcaAsistencia::ORIGEN_LECTOR_DNI => 'dni_lector',
            MarcaAsistencia::ORIGEN_QR => 'qr_proyeccion',
            default => 'manual',
        };
    }

    private function verificarSesion(Curso $curso, int $sesion): void
    {
        $totalSesiones = max(1, (int) ($curso->total_sesiones ?: 4));

        if ($sesion < 1 || $sesion > $totalSesiones) {
            throw ValidationException::withMessages([
                'sesion' => "El número de sesión debe estar entre 1 y {$totalSesiones}.",
            ]);
        }
    }
}

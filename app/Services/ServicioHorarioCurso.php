<?php

namespace App\Services;

use App\Enums\EstadoCurso;
use App\Models\Curso;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

class ServicioHorarioCurso
{
    /**
     * @var array<string, array{hora_inicio: string, ubicacion_defecto: string}>
     */
    private const MODALIDADES_BASE = [
        'presencial' => [
            'hora_inicio' => '08:30',
            'ubicacion_defecto' => 'Auditorio Municipal MDSJ',
        ],
        'virtual' => [
            'hora_inicio' => '18:30',
            'ubicacion_defecto' => 'Sala Virtual Institucional',
        ],
        'hibrido' => [
            'hora_inicio' => '15:00',
            'ubicacion_defecto' => 'Auditorio MDSJ / Sala Virtual',
        ],
    ];

    /**
     * Construye el cronograma y sesiones de una capacitación.
     *
     * @return array{
     *     curso_id: int|null,
     *     codigo: string,
     *     titulo: string,
     *     modalidad: string,
     *     estado: string,
     *     docente: string,
     *     fecha_inicio: string,
     *     fecha_fin: string,
     *     horas: int,
     *     total_sesiones: int,
     *     minutos_sesion: int,
     *     rango_horario: string,
     *     ubicacion: string,
     *     inscripciones_count: int,
     *     capacidad: int,
     *     sesiones: list<array{
     *         numero_sesion: int,
     *         fecha: string,
     *         fecha_formateada: string,
     *         hora_inicio: string,
     *         hora_fin: string,
     *         rango_horario: string,
     *         ubicacion: string,
     *         modalidad: string
     *     }>
     * }
     */
    public function construirHorarioCurso(Curso $curso): array
    {
        if (empty($curso->fecha_inicio) || empty($curso->fecha_fin)) {
            throw new InvalidArgumentException('Las fechas de inicio y fin son obligatorias para generar el horario.');
        }

        $inicio = Carbon::parse($curso->fecha_inicio)->startOfDay();
        $fin = Carbon::parse($curso->fecha_fin)->startOfDay();

        if ($fin->lt($inicio)) {
            throw new InvalidArgumentException('La fecha de fin no puede ser anterior a la fecha de inicio.');
        }

        $horas = (int) $curso->horas;
        $sesionesCrudas = $curso->getAttribute('total_sesiones');
        $totalSesiones = $sesionesCrudas === null ? 4 : (int) $sesionesCrudas;

        if ($horas <= 0 || $totalSesiones <= 0) {
            throw new InvalidArgumentException('Las horas académicas y el número de sesiones deben ser mayores a cero.');
        }

        $modalidad = $this->normalizarModalidad($curso->modalidad);
        $minutosSesion = max(1, (int) round(($horas * 60) / $totalSesiones));
        $bloque = $this->resolverBloqueHorario($modalidad, $minutosSesion, $curso->enlace_reunion_virtual);
        $sesiones = $this->distribuirSesiones($inicio, $fin, $totalSesiones, $bloque, $modalidad);

        return [
            'curso_id' => $curso->id ? (int) $curso->id : null,
            'codigo' => (string) $curso->codigo,
            'titulo' => (string) $curso->titulo,
            'modalidad' => $modalidad,
            'estado' => $this->resolverValorEstado($curso->estado),
            'docente' => $curso->nombre_docente_mostrar,
            'fecha_inicio' => $inicio->toDateString(),
            'fecha_fin' => $fin->toDateString(),
            'horas' => $horas,
            'total_sesiones' => $totalSesiones,
            'minutos_sesion' => $minutosSesion,
            'rango_horario' => "{$bloque['hora_inicio']} - {$bloque['hora_fin']}",
            'ubicacion' => $bloque['ubicacion'],
            'inscripciones_count' => (int) ($curso->inscripciones_count ?? 0),
            'capacidad' => (int) ($curso->capacidad ?? 0),
            'sesiones' => $sesiones,
        ];
    }

    /**
     * Consulta y filtra horarios de una colección de cursos.
     *
     * @param  iterable<int, Curso>  $cursos
     * @param  array{busqueda?: ?string, modalidad?: ?string, estado?: ?string, fecha?: ?string}  $filtros
     * @return list<array<string, mixed>>
     */
    public function consultarHorarios(iterable $cursos, array $filtros = []): array
    {
        $busqueda = mb_strtolower(trim((string) ($filtros['busqueda'] ?? '')));
        $modalidad = trim((string) ($filtros['modalidad'] ?? 'todos'));
        $estado = trim((string) ($filtros['estado'] ?? 'todos'));
        $fechaObjetivo = $this->analizarFiltroFecha($filtros['fecha'] ?? null);

        $horarios = [];

        foreach ($cursos as $curso) {
            $horario = $this->construirHorarioCurso($curso);

            if (! $this->cumpleFiltros($horario, $busqueda, $modalidad, $estado, $fechaObjetivo)) {
                continue;
            }

            $horarios[] = $horario;
        }

        usort($horarios, fn (array $a, array $b): int => [$a['fecha_inicio'], $a['codigo']] <=> [$b['fecha_inicio'], $b['codigo']]);

        return $horarios;
    }

    /**
     * Determina si dos cursos activos asignados al mismo docente presentan cruce de horario.
     */
    public function tieneConflictoDocente(Curso $primero, Curso $segundo): bool
    {
        if ($primero->docente_id === null || $segundo->docente_id === null) {
            return false;
        }

        if ((int) $primero->docente_id !== (int) $segundo->docente_id) {
            return false;
        }

        $estadosInactivos = [EstadoCurso::Concluido->value, EstadoCurso::Cancelado->value];
        if (
            in_array($this->resolverValorEstado($primero->estado), $estadosInactivos, true)
            || in_array($this->resolverValorEstado($segundo->estado), $estadosInactivos, true)
        ) {
            return false;
        }

        $horarioPrimero = $this->construirHorarioCurso($primero);
        $horarioSegundo = $this->construirHorarioCurso($segundo);

        $fechasSeCruzan = $horarioPrimero['fecha_inicio'] <= $horarioSegundo['fecha_fin']
            && $horarioSegundo['fecha_inicio'] <= $horarioPrimero['fecha_fin'];

        if (! $fechasSeCruzan) {
            return false;
        }

        [$inicioPrimero, $finPrimero] = explode(' - ', $horarioPrimero['rango_horario']);
        [$inicioSegundo, $finSegundo] = explode(' - ', $horarioSegundo['rango_horario']);

        return $inicioPrimero < $finSegundo && $inicioSegundo < $finPrimero;
    }

    /**
     * Busca un curso activo existente del mismo docente cuyo horario se superponga.
     */
    public function buscarConflictoDocente(Curso $candidato, ?int $ignorarCursoId = null): ?Curso
    {
        if ($candidato->docente_id === null) {
            return null;
        }

        $cursosActivos = Curso::query()
            ->where('docente_id', $candidato->docente_id)
            ->when($ignorarCursoId !== null, function ($consulta) use ($ignorarCursoId): void {
                $consulta->whereKeyNot($ignorarCursoId);
            })
            ->whereNotIn('estado', [EstadoCurso::Concluido->value, EstadoCurso::Cancelado->value])
            ->whereDate('fecha_inicio', '<=', $candidato->fecha_fin)
            ->whereDate('fecha_fin', '>=', $candidato->fecha_inicio)
            ->get();

        foreach ($cursosActivos as $existente) {
            if ($this->tieneConflictoDocente($candidato, $existente)) {
                return $existente;
            }
        }

        return null;
    }

    /**
     * @return array{hora_inicio: string, hora_fin: string, ubicacion: string}
     */
    private function resolverBloqueHorario(string $modalidad, int $minutosSesion, ?string $urlVirtual): array
    {
        $config = self::MODALIDADES_BASE[$modalidad] ?? self::MODALIDADES_BASE['presencial'];
        $minutosBloque = min(Curso::MINUTOS_MAXIMOS_BLOQUE_SESION, max(45, $minutosSesion));

        $horaInicio = Carbon::createFromFormat('H:i', $config['hora_inicio']);
        $horaFin = $horaInicio->copy()->addMinutes($minutosBloque);

        $ubicacion = $config['ubicacion_defecto'];
        if (in_array($modalidad, ['virtual', 'hibrido'], true) && ! empty($urlVirtual)) {
            $ubicacion = $urlVirtual;
        }

        return [
            'hora_inicio' => $horaInicio->format('H:i'),
            'hora_fin' => $horaFin->format('H:i'),
            'ubicacion' => $ubicacion,
        ];
    }

    /**
     * @param  array{hora_inicio: string, hora_fin: string, ubicacion: string}  $bloque
     * @return list<array{
     *     numero_sesion: int,
     *     fecha: string,
     *     fecha_formateada: string,
     *     hora_inicio: string,
     *     hora_fin: string,
     *     rango_horario: string,
     *     ubicacion: string,
     *     modalidad: string
     * }>
     */
    private function distribuirSesiones(
        Carbon $inicio,
        Carbon $fin,
        int $totalSesiones,
        array $bloque,
        string $modalidad,
    ): array {
        $diasTotales = (int) $inicio->diffInDays($fin);
        $sesiones = [];

        for ($indice = 0; $indice < $totalSesiones; $indice++) {
            $desplazamientoDias = $totalSesiones === 1
                ? 0
                : (int) round(($indice * $diasTotales) / ($totalSesiones - 1));

            $fechaSesion = $inicio->copy()->addDays($desplazamientoDias);

            $sesiones[] = [
                'numero_sesion' => $indice + 1,
                'fecha' => $fechaSesion->toDateString(),
                'fecha_formateada' => $fechaSesion->format('d/m/Y'),
                'hora_inicio' => $bloque['hora_inicio'],
                'hora_fin' => $bloque['hora_fin'],
                'rango_horario' => "{$bloque['hora_inicio']} - {$bloque['hora_fin']}",
                'ubicacion' => $bloque['ubicacion'],
                'modalidad' => $modalidad,
            ];
        }

        return $sesiones;
    }

    /**
     * @param  array<string, mixed>  $horario
     */
    private function cumpleFiltros(
        array $horario,
        string $busqueda,
        string $modalidad,
        string $estado,
        ?string $fechaObjetivo,
    ): bool {
        if ($modalidad !== '' && $modalidad !== 'todos' && $modalidad !== 'all' && $horario['modalidad'] !== $modalidad) {
            return false;
        }

        if ($estado !== '' && $estado !== 'todos' && $estado !== 'all' && $horario['estado'] !== $estado) {
            return false;
        }

        if ($fechaObjetivo !== null) {
            if ($fechaObjetivo < $horario['fecha_inicio'] || $fechaObjetivo > $horario['fecha_fin']) {
                return false;
            }
        }

        if ($busqueda !== '') {
            $textoBusqueda = mb_strtolower(implode(' ', [
                (string) $horario['codigo'],
                (string) $horario['titulo'],
                (string) $horario['docente'],
                (string) $horario['ubicacion'],
            ]));

            if (! str_contains($textoBusqueda, $busqueda)) {
                return false;
            }
        }

        return true;
    }

    private function normalizarModalidad(?string $modalidad): string
    {
        $limpia = mb_strtolower(trim((string) $modalidad));

        return array_key_exists($limpia, self::MODALIDADES_BASE) ? $limpia : 'presencial';
    }

    private function resolverValorEstado(EstadoCurso|string|null $estado): string
    {
        if ($estado instanceof EstadoCurso) {
            return $estado->value;
        }

        return trim((string) ($estado ?: EstadoCurso::Abierto->value));
    }

    private function analizarFiltroFecha(?string $fecha): ?string
    {
        $limpia = trim((string) $fecha);
        if ($limpia === '') {
            return null;
        }

        try {
            return Carbon::parse($limpia)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}

<?php

namespace App\Services;

use App\Enums\EstadoAsistencia;
use App\Enums\EstadoInscripcion;
use App\Models\Curso;
use App\Models\Inscripcion;

class ServicioEvaluacionAcademica
{
    public const NOTA_APROBATORIA = 11.0;

    public const ASISTENCIA_MINIMA_DEFECTO = 75;

    /**
     * Total efectivo de sesiones de un curso (mínimo 1 para evitar divisiones por cero).
     */
    public function totalSesiones(Curso $curso): int
    {
        return max(1, (int) ($curso->total_sesiones ?: 4));
    }

    /**
     * Porcentaje mínimo de asistencia configurado en el curso (preservando el 0 %).
     */
    public function porcentajeAsistenciaRequerido(Curso $curso): int
    {
        return $curso->porcentaje_asistencia_minima ?? self::ASISTENCIA_MINIMA_DEFECTO;
    }

    /**
     * Calcula el porcentaje oficial de asistencia acotado al total de sesiones del curso.
     */
    public function calcularPorcentajeAsistencia(int $sesionesAsistidas, Curso $curso): float
    {
        $totalSesiones = $this->totalSesiones($curso);
        $sesionesAcotadas = min(max(0, $sesionesAsistidas), $totalSesiones);

        return round(($sesionesAcotadas / $totalSesiones) * 100, 1);
    }

    /**
     * Cuenta las asistencias válidas de una inscripción empleando relaciones precargadas si existen.
     */
    public function contarRegistrosAsistidos(Inscripcion $inscripcion): int
    {
        if ($inscripcion->relationLoaded('registrosAsistencia')) {
            return $inscripcion->registrosAsistencia
                ->whereIn('estado', EstadoAsistencia::valoresContabilizados())
                ->count();
        }

        return $inscripcion->registrosAsistencia()
            ->whereIn('estado', EstadoAsistencia::valoresContabilizados())
            ->count();
    }

    /**
     * Regla única institucional de aprobación: Asistencia >= mínimo del curso Y Nota >= 11.00.
     */
    public function cumpleCriteriosAprobacion(Curso $curso, float $porcentajeAsistencia, ?float $notaFinal): bool
    {
        $asistenciaMinima = $this->porcentajeAsistenciaRequerido($curso);
        $nota = $notaFinal ?? 0.0;

        return $porcentajeAsistencia >= $asistenciaMinima && $nota >= self::NOTA_APROBATORIA;
    }

    /**
     * Evalúa integralmente una inscripción para cierre de acta o emisión de certificados.
     *
     * @return array{sesiones_asistidas: int, porcentaje_asistencia: float, aprobado: bool, estado: EstadoInscripcion}
     */
    public function evaluar(Curso $curso, Inscripcion $inscripcion, ?int $conteoAsistidas = null): array
    {
        $sesiones = $conteoAsistidas ?? $this->contarRegistrosAsistidos($inscripcion);
        $porcentaje = $this->calcularPorcentajeAsistencia($sesiones, $curso);
        $nota = $inscripcion->nota_final !== null ? (float) $inscripcion->nota_final : null;
        $aprobado = $this->cumpleCriteriosAprobacion($curso, $porcentaje, $nota);

        return [
            'sesiones_asistidas' => $sesiones,
            'porcentaje_asistencia' => $porcentaje,
            'aprobado' => $aprobado,
            'estado' => $aprobado ? EstadoInscripcion::Aprobado : EstadoInscripcion::Reprobado,
        ];
    }
}

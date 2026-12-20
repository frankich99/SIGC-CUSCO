<?php

namespace App\Http\Controllers;

use App\Enums\EstadoInscripcion;
use App\Models\Curso;
use App\Models\Inscripcion;
use App\Models\RegistroAsistencia;
use App\Services\FormateadorAcademicoEspanol;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use RuntimeException;

class ControladorReporteCurso extends Controller
{
    public function __construct(private readonly FormateadorAcademicoEspanol $formateador) {}

    /**
     * Exporta la matriz integral de asistencias por sesión en formato CSV UTF-8 BOM.
     */
    public function exportarAsistenciaCsv(Curso $curso): Response
    {
        Gate::authorize('gestionarAcademico', $curso);

        $inscripciones = $curso->inscripciones()
            ->where('estado', '!=', EstadoInscripcion::Cancelado->value)
            ->with('registrosAsistencia')
            ->orderBy('paterno')
            ->orderBy('nombres')
            ->get();
        $inscripciones->each(fn (Inscripcion $inscripcion) => $inscripcion->setRelation('curso', $curso));

        $totalSesiones = $curso->total_sesiones ?: 4;

        $encabezados = ['Nro', 'DNI', 'Apellidos y Nombres', 'Correo Electrónico', 'Teléfono'];
        for ($sesion = 1; $sesion <= $totalSesiones; $sesion++) {
            $encabezados[] = "Sesión {$sesion}";
        }
        $encabezados[] = 'Total Asistencias';
        $encabezados[] = '% Asistencia';
        $encabezados[] = 'Horas Efectivas (permanencia)';
        $encabezados[] = 'Estado';

        $flujo = fopen('php://temp', 'r+');
        if (! is_resource($flujo)) {
            throw new RuntimeException('No se pudo abrir el flujo temporal para la exportación.');
        }

        fwrite($flujo, "\xEF\xBB\xBF");
        fputcsv($flujo, $encabezados, ';', '"', '');

        foreach ($inscripciones as $indice => $inscripcion) {
            $fila = [
                $indice + 1,
                $this->sanitizarCeldaCsv($inscripcion->dni),
                $this->sanitizarCeldaCsv($inscripcion->nombre_completo),
                $this->sanitizarCeldaCsv($inscripcion->correo),
                $inscripcion->telefono ? $this->sanitizarCeldaCsv($inscripcion->telefono) : '-',
            ];

            $registrosPorSesion = $inscripcion->registrosAsistencia->keyBy('numero_sesion');

            for ($sesion = 1; $sesion <= $totalSesiones; $sesion++) {
                $registro = $registrosPorSesion->get($sesion);
                $fila[] = $registro ? $this->formatearCeldaAsistencia($registro) : 'FALTA';
            }

            $minutosRegistrados = $inscripcion->registrosAsistencia
                ->map(fn (RegistroAsistencia $registro): ?int => $registro->minutos_presente ?? ($registro->minutos_asistidos > 0 ? $registro->minutos_asistidos : null))
                ->filter(fn (?int $minutos): bool => $minutos !== null);

            $fila[] = $inscripcion->sesiones_asistidas;
            $fila[] = "{$inscripcion->porcentaje_asistencia}%";
            $fila[] = $minutosRegistrados->isEmpty()
                ? '-'
                : number_format($minutosRegistrados->sum() / 60, 2);
            $fila[] = mb_strtoupper($inscripcion->estado);

            fputcsv($flujo, $fila, ';', '"', '');
        }

        rewind($flujo);
        $contenidoCsv = stream_get_contents($flujo) ?: '';
        fclose($flujo);

        $nombreArchivo = 'Asistencia_'.preg_replace('/[^A-Za-z0-9_-]/', '_', $curso->codigo).'.csv';

        return response($contenidoCsv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$nombreArchivo}\"",
        ]);
    }

    /**
     * Exporta el acta oficial de calificaciones vigesimales en formato CSV UTF-8 BOM.
     */
    public function exportarActaCsv(Curso $curso): Response
    {
        Gate::authorize('gestionarAcademico', $curso);

        $inscripciones = $curso->inscripciones()
            ->where('estado', '!=', EstadoInscripcion::Cancelado->value)
            ->orderBy('paterno')
            ->orderBy('nombres')
            ->get();
        $inscripciones->each(fn (Inscripcion $inscripcion) => $inscripcion->setRelation('curso', $curso));

        $encabezados = [
            'Nro',
            'DNI',
            'Apellidos y Nombres',
            'Correo',
            'Sesiones Asistidas',
            '% Asistencia',
            'Nota Vigesimal (0-20)',
            'Condición Final',
            'Código Certificado',
            'Firma Hash SHA-256',
        ];

        $flujo = fopen('php://temp', 'r+');
        if (! is_resource($flujo)) {
            throw new RuntimeException('No se pudo abrir el flujo temporal para el acta oficial.');
        }

        fwrite($flujo, "\xEF\xBB\xBF");
        fputcsv($flujo, $encabezados, ';', '"', '');

        foreach ($inscripciones as $indice => $inscripcion) {
            $fila = [
                $indice + 1,
                $this->sanitizarCeldaCsv($inscripcion->dni),
                $this->sanitizarCeldaCsv($inscripcion->nombre_completo),
                $this->sanitizarCeldaCsv($inscripcion->correo),
                $inscripcion->sesiones_asistidas,
                "{$inscripcion->porcentaje_asistencia}%",
                $inscripcion->nota_final !== null ? number_format((float) $inscripcion->nota_final, 1) : '-',
                mb_strtoupper($inscripcion->estado),
                $inscripcion->codigo_certificado ? $this->sanitizarCeldaCsv($inscripcion->codigo_certificado) : '-',
                $inscripcion->hash_certificado ? $this->sanitizarCeldaCsv($inscripcion->hash_certificado) : '-',
            ];

            fputcsv($flujo, $fila, ';', '"', '');
        }

        rewind($flujo);
        $contenidoCsv = stream_get_contents($flujo) ?: '';
        fclose($flujo);

        $nombreArchivo = 'Acta_Oficial_'.preg_replace('/[^A-Za-z0-9_-]/', '_', $curso->codigo).'.csv';

        return response($contenidoCsv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$nombreArchivo}\"",
        ]);
    }

    /**
     * Renderiza el Acta Oficial de Evaluación y Asistencia en formato imprimible A4.
     */
    public function reporteActa(Curso $curso): InertiaResponse
    {
        Gate::authorize('gestionarAcademico', $curso);

        $curso->load('docente:id,name,paterno,materno,email,rol');
        $inscripciones = $curso->inscripciones()
            ->with('registrosAsistencia')
            ->where('estado', '!=', EstadoInscripcion::Cancelado->value)
            ->orderBy('paterno')
            ->orderBy('nombres')
            ->get();
        $inscripciones->each(fn (Inscripcion $inscripcion) => $inscripcion->setRelation('curso', $curso));

        $totalInscritos = $inscripciones->count();
        $cantidadAprobados = $inscripciones->where('estado', EstadoInscripcion::Aprobado->value)->count();
        $cantidadReprobados = $inscripciones->where('estado', EstadoInscripcion::Reprobado->value)->count();
        $cantidadEnProgreso = $inscripciones->whereIn('estado', EstadoInscripcion::valoresEnProceso())->count();
        $promedioNotas = $inscripciones->whereNotNull('nota_final')->avg('nota_final');
        $promedioAsistencia = $inscripciones->avg('porcentaje_asistencia');

        $participantes = $inscripciones->map(function (Inscripcion $inscripcion): array {
            $nota = $inscripcion->nota_final !== null ? (float) $inscripcion->nota_final : null;

            return [
                'id' => $inscripcion->id,
                'dni' => $inscripcion->dni,
                'nombre_completo' => $inscripcion->nombre_completo,
                'sesiones_asistidas' => $inscripcion->sesiones_asistidas,
                'porcentaje_asistencia' => $inscripcion->porcentaje_asistencia,
                'nota_final' => $nota !== null ? number_format($nota, 1) : '-',
                'nota_final_texto' => $nota !== null ? $this->formateador->formatearNotaTexto($nota) : '-',
                'estado' => $inscripcion->estado,
                'unidad_organica' => $inscripcion->unidad_organica ?: 'General',
                'cargo' => $inscripcion->cargo ?: 'Participante',
                'codigo_certificado' => $inscripcion->codigo_certificado ?: '-',
                'hash_certificado' => $inscripcion->hash_certificado ?: '-',
            ];
        });

        $rangoFechasFormal = $this->formateador->formatearRangoFechas($curso->fecha_inicio, $curso->fecha_fin);
        $fechaActa = $curso->acta_cerrada_en ?: Carbon::now();
        $fechaActaFormal = $this->formateador->formatearFecha($fechaActa);

        return Inertia::render('cursos/reportes/ActaOficial', [
            'curso' => [
                'id' => $curso->id,
                'codigo' => $curso->codigo,
                'codigo_pdp' => $curso->codigo_pdp,
                'categoria_pdp' => $curso->categoria_pdp,
                'modalidad' => $curso->modalidad,
                'titulo' => $curso->titulo,
                'institucion' => $curso->institucion,
                'horas' => $curso->horas,
                'total_sesiones' => $curso->total_sesiones,
                'porcentaje_asistencia_minima' => $curso->porcentaje_asistencia_minima,
                'estado' => is_string($curso->estado) ? $curso->estado : $curso->estado->value,
                'acta_cerrada' => $curso->actaEstaCerrada(),
                'acta_cerrada_en' => $curso->acta_cerrada_en?->format('d/m/Y H:i'),
                'rango_fechas_formal' => $rangoFechasFormal,
                'fecha_acta_formal' => $fechaActaFormal,
                'nombre_docente' => $curso->nombre_docente_mostrar,
            ],
            'estadisticas' => [
                'total_inscritos' => $totalInscritos,
                'cantidad_aprobados' => $cantidadAprobados,
                'cantidad_reprobados' => $cantidadReprobados,
                'cantidad_en_progreso' => $cantidadEnProgreso,
                'tasa_aprobacion' => ($cantidadAprobados + $cantidadReprobados) > 0
                    ? round(($cantidadAprobados / ($cantidadAprobados + $cantidadReprobados)) * 100, 1)
                    : 0.0,
                'promedio_notas' => $promedioNotas !== null ? round((float) $promedioNotas, 1) : '-',
                'promedio_asistencia' => $promedioAsistencia !== null ? round((float) $promedioAsistencia, 1) : '-',
            ],
            'participantes' => $participantes,
        ]);
    }

    private function formatearCeldaAsistencia(RegistroAsistencia $registro): string
    {
        $origen = match ($registro->metodo) {
            'dni_lector', 'escaner_dni_auditorio' => 'lector DNI',
            'qr_proyeccion' => 'QR',
            'manual' => 'manual',
            'offline_sync' => 'offline',
            'scan' => 'credencial',
            default => $registro->metodo,
        };

        $celda = mb_strtoupper(str_replace('_', ' ', $registro->estado))." ({$origen})";

        $minutos = $registro->minutos_presente ?? ($registro->minutos_asistidos > 0 ? $registro->minutos_asistidos : null);
        if ($minutos !== null) {
            $celda .= " {$minutos} min";
        }

        if ($registro->justificacion) {
            $celda .= ' [justificada]';
        }

        return $celda;
    }

    /**
     * Neutraliza fórmulas potencialmente ejecutables en hojas de cálculo (CWE-1236).
     */
    private function sanitizarCeldaCsv(?string $valor): string
    {
        $texto = (string) ($valor ?? '');

        if ($texto !== '' && preg_match('/^\s*[=+\-@]/u', $texto) === 1) {
            return "'".$texto;
        }

        return $texto;
    }
}

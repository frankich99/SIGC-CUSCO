<?php

namespace App\Console\Commands;

use App\Models\Curso;
use App\Models\Inscripcion;
use App\Models\RegistroAsistencia;
use App\Services\ServicioCertificado;
use Illuminate\Console\Command;

class SanearDatosAcademicosCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'academico:sanear';

    /**
     * @var string
     */
    protected $description = 'Sanea datos académicos, sincroniza asistencias con actas cerradas y alinea firmas HMAC-SHA-256';

    public function handle(): int
    {
        $this->info('Iniciando saneamiento de datos académicos...');

        $cursosCerrados = Curso::whereNotNull('acta_cerrada_en')->get();
        foreach ($cursosCerrados as $curso) {
            $curso->update(['estado' => 'concluido']);
        }

        $credencialesActualizadas = 0;
        $inscripcionesSinCredencial = Inscripcion::query()
            ->where(function ($consulta): void {
                $consulta->whereNull('codigo_credencial')
                    ->orWhere('codigo_credencial', '');
            })
            ->get();

        foreach ($inscripcionesSinCredencial as $inscripcion) {
            $inscripcion->update([
                'codigo_credencial' => Inscripcion::generarCodigoCredencial(
                    (int) $inscripcion->curso_id,
                    $inscripcion->dni,
                ),
            ]);
            $credencialesActualizadas++;
        }

        $this->info("Credenciales generadas para inscripciones sin código: {$credencialesActualizadas}.");

        $inscripcionesActivas = Inscripcion::query()
            ->with(['curso', 'registrosAsistencia'])
            ->where('estado', '!=', 'cancelado')
            ->get();

        // Reconcilia sesiones_asistidas únicamente a partir de registros reales (nunca fabrica asistencias).
        foreach ($inscripcionesActivas as $inscripcion) {
            $maxSesiones = max(1, (int) ($inscripcion->curso->total_sesiones ?: 4));
            $conteoReal = $inscripcion->registrosAsistencia
                ->filter(fn (RegistroAsistencia $registro): bool => $registro->numero_sesion >= 1
                    && $registro->numero_sesion <= $maxSesiones
                    && in_array($registro->estado, RegistroAsistencia::ESTADOS_CONTABILIZADOS, true))
                ->count();

            if ((int) $inscripcion->sesiones_asistidas !== $conteoReal) {
                $inscripcion->update(['sesiones_asistidas' => $conteoReal]);
            }
        }

        $aprobadas = Inscripcion::with('curso')
            ->where('estado', 'aprobado')
            ->whereNotNull('nota_final')
            ->whereHas('curso', fn ($consulta) => $consulta->whereNotNull('acta_cerrada_en'))
            ->get();

        foreach ($aprobadas as $inscripcion) {
            if (! empty($inscripcion->codigo_certificado) && empty($inscripcion->hash_certificado)) {
                $inscripcion->update([
                    'hash_certificado' => ServicioCertificado::firmar($inscripcion),
                    'certificado_emitido_en' => $inscripcion->certificado_emitido_en ?: now(),
                ]);
            }
        }

        $this->info('¡Saneamiento académico completado con éxito!');

        return Command::SUCCESS;
    }
}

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

        $inscripcionesConSesiones = Inscripcion::where('sesiones_asistidas', '>', 0)->get();
        foreach ($inscripcionesConSesiones as $inscripcion) {
            for ($sesion = 1; $sesion <= $inscripcion->sesiones_asistidas; $sesion++) {
                RegistroAsistencia::firstOrCreate(
                    [
                        'curso_id' => $inscripcion->curso_id,
                        'inscripcion_id' => $inscripcion->id,
                        'numero_sesion' => $sesion,
                    ],
                    [
                        'estado' => 'presente',
                        'metodo' => 'qr_proyeccion',
                        'registrado_en' => now(),
                    ],
                );
            }
        }

        $aprobadas = Inscripcion::with('curso')
            ->where('estado', 'aprobado')
            ->whereNotNull('nota_final')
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

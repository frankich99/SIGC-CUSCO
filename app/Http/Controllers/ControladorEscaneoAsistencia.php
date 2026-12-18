<?php

namespace App\Http\Controllers;

use App\Models\Curso;
use App\Models\Inscripcion;
use App\Models\Usuario;
use App\Services\ServicioAsistencia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ControladorEscaneoAsistencia extends Controller
{
    /**
     * Muestra la pantalla de confirmación de asistencia al escanear un QR firmado.
     */
    public function mostrar(Request $solicitud, Curso $curso, int $sesion): Response
    {
        $this->verificarSesion($curso, $sesion);
        $inscripcion = $this->buscarInscripcionParticipante($solicitud, $curso);

        abort_if(! $inscripcion, 403, 'No tienes una inscripción activa en esta capacitación.');

        return Inertia::render('asistencia/Escaneo', [
            'curso' => [
                'id' => $curso->id,
                'codigo' => $curso->codigo,
                'titulo' => $curso->titulo,
            ],
            'sesion' => $sesion,
            'inscripcion' => [
                'id' => $inscripcion->id,
                'nombre_completo' => $inscripcion->nombre_completo,
                'sesiones_asistidas' => $inscripcion->sesiones_asistidas,
            ],
        ]);
    }

    /**
     * Registra la asistencia del participante autenticado desde el enlace QR firmado.
     */
    public function guardar(
        Request $solicitud,
        Curso $curso,
        int $sesion,
        ServicioAsistencia $servicioAsistencia,
    ): RedirectResponse {
        $this->verificarSesion($curso, $sesion);
        $inscripcion = $this->buscarInscripcionParticipante($solicitud, $curso);

        abort_if(! $inscripcion, 403, 'No tienes una inscripción activa en esta capacitación.');

        $registro = $servicioAsistencia->registrar(
            $curso,
            $inscripcion,
            $sesion,
            'presente',
            'qr_proyeccion',
            $solicitud->user()?->id,
        );

        if ($registro === null) {
            return back()->with('warning', "Tu asistencia a la sesión {$sesion} ya estaba registrada.");
        }

        return back()->with('success', "Asistencia registrada para la sesión {$sesion}.");
    }

    private function buscarInscripcionParticipante(Request $solicitud, Curso $curso): ?Inscripcion
    {
        /** @var Usuario $usuario */
        $usuario = $solicitud->user();

        return Inscripcion::query()
            ->where('curso_id', $curso->id)
            ->where('estado', '!=', 'cancelado')
            ->where(function ($consulta) use ($usuario): void {
                $consulta->where('usuario_id', $usuario->id);

                if ($usuario->dni) {
                    $consulta->orWhere('dni', $usuario->dni);
                }
            })
            ->first();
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

<?php

namespace App\Http\Controllers;

use App\Http\Requests\GuardarAvisoCursoRequest;
use App\Models\AvisoCurso;
use App\Models\Curso;
use App\Models\Usuario;
use App\Services\ServicioNotificacionCurso;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class ControladorNotificacionCurso extends Controller
{
    /**
     * Envía un recordatorio o aviso oficial a los participantes activos del curso.
     */
    public function guardar(
        GuardarAvisoCursoRequest $solicitud,
        Curso $curso,
        ServicioNotificacionCurso $servicioNotificacion,
    ): RedirectResponse {
        $datosValidados = $solicitud->validated();

        $aviso = $servicioNotificacion->enviarComunicadoMasivo(
            curso: $curso,
            tipo: (string) $datosValidados['tipo'],
            titulo: trim((string) $datosValidados['titulo']),
            mensaje: trim((string) $datosValidados['mensaje']),
            emisorId: $solicitud->user()?->id,
        );

        return back()->with(
            'success',
            "Comunicado enviado exitosamente ({$aviso->cantidad_destinatarios} destinatario(s) notificado(s)).",
        );
    }

    /**
     * Elimina un aviso del historial del curso.
     */
    public function eliminar(Curso $curso, AvisoCurso $aviso): RedirectResponse
    {
        Gate::authorize('gestionarAcademico', $curso);

        if ($aviso->curso_id !== $curso->id) {
            abort(404);
        }

        $aviso->delete();

        return back()->with('success', 'Comunicado eliminado del historial.');
    }

    /**
     * Marca una notificación individual del usuario autenticado como leída.
     */
    public function marcarComoLeida(Request $solicitud, string $notificacionId): RedirectResponse|JsonResponse
    {
        /** @var Usuario $usuario */
        $usuario = $solicitud->user();

        if (Str::isUuid($notificacionId)) {
            $notificacion = $usuario->notifications()->whereKey($notificacionId)->first();
            if ($notificacion && $notificacion->read_at === null) {
                $notificacion->markAsRead();
            }
        }

        if ($solicitud->wantsJson()) {
            return response()->json(['exito' => true]);
        }

        return back();
    }

    /**
     * Marca todas las notificaciones pendientes del usuario autenticado como leídas.
     */
    public function marcarTodasComoLeidas(Request $solicitud): RedirectResponse|JsonResponse
    {
        /** @var Usuario $usuario */
        $usuario = $solicitud->user();

        $usuario->unreadNotifications()->update(['read_at' => now()]);

        if ($solicitud->wantsJson()) {
            return response()->json(['exito' => true]);
        }

        return back()->with('success', 'Todas las notificaciones fueron marcadas como leídas.');
    }
}

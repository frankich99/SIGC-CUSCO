<?php

namespace App\Http\Controllers;

use App\Enums\EstadoAsistencia;
use App\Enums\EstadoInscripcion;
use App\Http\Requests\Asistencia\GuardarAsistenciaCredencialRequest;
use App\Http\Requests\Asistencia\GuardarAsistenciaPermanenciaRequest;
use App\Http\Requests\Asistencia\RegistrarAsistenciaSesionRequest;
use App\Http\Requests\Asistencia\SincronizarAsistenciaOfflineRequest;
use App\Models\Curso;
use App\Models\Inscripcion;
use App\Models\RegistroAsistencia;
use App\Services\ServicioAsistencia;
use App\Services\ServicioQrAsistencia;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ControladorAcademicoCurso extends Controller
{
    /**
     * Registra la asistencia de una sesión individual (manual o QR).
     */
    public function registrarAsistenciaSesion(
        RegistrarAsistenciaSesionRequest $solicitud,
        Curso $curso,
        int $sesion,
        ServicioAsistencia $servicioAsistencia,
    ): RedirectResponse|JsonResponse {
        $datosValidados = $solicitud->validated();

        $totalSesiones = max(1, (int) ($curso->total_sesiones ?: 4));
        if ($sesion < 1 || $sesion > $totalSesiones) {
            throw ValidationException::withMessages([
                'sesion' => "El número de sesión debe estar entre 1 y {$totalSesiones}.",
            ]);
        }

        $identificador = trim((string) $datosValidados['identificador']);
        $inscripcion = $this->buscarInscripcionActiva($curso, $identificador);

        if (! $inscripcion) {
            $mensaje = "No se encontró ningún participante inscrito con DNI o credencial '{$identificador}' en este curso.";

            if ($solicitud->wantsJson()) {
                return response()->json(['exito' => false, 'mensaje' => $mensaje], 404);
            }

            throw ValidationException::withMessages(['identificador' => $mensaje]);
        }

        $registro = $servicioAsistencia->registrar(
            $curso,
            $inscripcion,
            $sesion,
            $datosValidados['estado'] ?? EstadoAsistencia::Presente->value,
            $datosValidados['metodo'] ?? 'manual',
            Auth::id(),
        );

        if ($registro === null) {
            $mensaje = "La asistencia a la sesión {$sesion} ya estaba registrada para {$inscripcion->nombre_completo}.";

            if ($solicitud->wantsJson()) {
                return response()->json([
                    'exito' => false,
                    'ya_registrado' => true,
                    'mensaje' => $mensaje,
                ], 422);
            }

            return back()->with('error', $mensaje);
        }

        $inscripcion->refresh();
        $mensajeExito = "Asistencia registrada: sesión {$sesion} para {$inscripcion->nombre_completo}.";

        if ($solicitud->wantsJson()) {
            return response()->json([
                'exito' => true,
                'mensaje' => $mensajeExito,
                'participante' => [
                    'id' => $inscripcion->id,
                    'nombre_completo' => $inscripcion->nombre_completo,
                    'dni' => $inscripcion->dni,
                    'sesiones_asistidas' => $inscripcion->sesiones_asistidas,
                ],
            ]);
        }

        return back()->with('success', $mensajeExito);
    }

    /**
     * Genera el código QR firmado de corta duración para proyectar en aula.
     */
    public function qrSesion(Curso $curso, int $sesion, ServicioQrAsistencia $servicioQr): JsonResponse
    {
        Gate::authorize('gestionarAcademico', $curso);

        $totalSesiones = max(1, (int) ($curso->total_sesiones ?: 4));
        if ($sesion < 1 || $sesion > $totalSesiones) {
            throw ValidationException::withMessages([
                'sesion' => "El número de sesión debe estar entre 1 y {$totalSesiones}.",
            ]);
        }

        return response()->json($servicioQr->paraSesion($curso, $sesion));
    }

    /**
     * Sincroniza asistencias tomadas sin conexión desde el panel del curso.
     */
    public function sincronizarAsistenciaOffline(
        SincronizarAsistenciaOfflineRequest $solicitud,
        Curso $curso,
        ServicioAsistencia $servicioAsistencia,
    ): JsonResponse {
        $servicioAsistencia->verificarCursoAbierto($curso);
        $datosValidados = $solicitud->validated();

        $sincronizadas = 0;
        $omitidas = 0;
        $resultados = [];

        foreach (array_values($datosValidados['elementos']) as $indice => $elemento) {
            $identificador = trim((string) $elemento['identificador']);
            $sesion = (int) $elemento['numero_sesion'];

            $inscripcion = $this->buscarInscripcionActiva($curso, $identificador);

            if (! $inscripcion) {
                $omitidas++;
                $resultados[] = [
                    'indice' => $indice,
                    'dni' => $identificador,
                    'numero_sesion' => $sesion,
                    'estado' => 'omitida',
                    'mensaje' => "No se encontró participante inscrito con identificador '{$identificador}'.",
                ];

                continue;
            }

            $instanteRegistro = now();
            if (! empty($elemento['registrado_en'])) {
                try {
                    $parseado = Carbon::parse((string) $elemento['registrado_en'])->setTimezone($instanteRegistro->getTimezone());
                    if ($parseado->lessThanOrEqualTo($instanteRegistro->copy()->addMinutes(2)) && $parseado->greaterThanOrEqualTo($instanteRegistro->copy()->subDays(7))) {
                        $instanteRegistro = $parseado;
                    } else {
                        Log::warning('Sincronización offline: marca de tiempo fuera de rango', [
                            'curso_id' => $curso->id,
                            'inscripcion_id' => $inscripcion->id,
                            'numero_sesion' => $sesion,
                            'registrado_en' => (string) $elemento['registrado_en'],
                        ]);
                    }
                } catch (\Throwable $excepcion) {
                    Log::warning('Sincronización offline: marca de tiempo no parseable', [
                        'curso_id' => $curso->id,
                        'inscripcion_id' => $inscripcion->id,
                        'numero_sesion' => $sesion,
                        'registrado_en' => (string) $elemento['registrado_en'],
                        'error' => $excepcion->getMessage(),
                    ]);
                }
            }

            $registro = $servicioAsistencia->registrar(
                $curso,
                $inscripcion,
                $sesion,
                $elemento['estado'] ?? EstadoAsistencia::Presente->value,
                'offline_sync',
                Auth::id(),
                $instanteRegistro,
            );

            if ($registro === null) {
                $omitidas++;
                $resultados[] = [
                    'indice' => $indice,
                    'dni' => $inscripcion->dni,
                    'numero_sesion' => $sesion,
                    'estado' => 'duplicada',
                    'mensaje' => "La sesión {$sesion} ya estaba registrada para {$inscripcion->nombre_completo}.",
                ];

                continue;
            }

            $sincronizadas++;
            $resultados[] = [
                'indice' => $indice,
                'dni' => $inscripcion->dni,
                'numero_sesion' => $sesion,
                'estado' => 'sincronizada',
                'mensaje' => "Asistencia sincronizada para {$inscripcion->nombre_completo} (sesión {$sesion}).",
            ];
        }

        return response()->json([
            'exito' => true,
            'sincronizadas' => $sincronizadas,
            'omitidas' => $omitidas,
            'resultados' => $resultados,
            'mensaje' => "Sincronización finalizada: {$sincronizadas} asistencias registradas con éxito.",
        ]);
    }

    /**
     * Registra asistencia rápida mediante código de credencial o DNI.
     */
    public function registrarPorCredencial(
        GuardarAsistenciaCredencialRequest $solicitud,
        Curso $curso,
        ServicioAsistencia $servicioAsistencia,
    ): JsonResponse {
        $datosValidados = $solicitud->validated();

        if ($curso->actaEstaCerrada()) {
            return response()->json([
                'exito' => false,
                'mensaje' => 'No se puede registrar asistencia porque el acta oficial del curso está cerrada.',
            ], 422);
        }

        $codigoLimpio = trim((string) $datosValidados['codigo']);
        $inscripcion = $this->buscarInscripcionActiva($curso, $codigoLimpio);

        if (! $inscripcion) {
            return response()->json([
                'exito' => false,
                'mensaje' => "No se encontró ningún participante inscrito con el código o DNI '{$codigoLimpio}'.",
            ], 404);
        }

        $estado = $datosValidados['estado'] ?? 'presente';
        $registro = $servicioAsistencia->registrar(
            $curso,
            $inscripcion,
            (int) $datosValidados['numero_sesion'],
            $estado,
            'scan',
            Auth::id(),
        );

        if ($registro === null) {
            return response()->json([
                'exito' => false,
                'ya_registrado' => true,
                'mensaje' => "{$inscripcion->nombre_completo} ya está registrado en la sesión {$datosValidados['numero_sesion']}.",
            ], 422);
        }

        $inscripcion->refresh();

        return response()->json([
            'exito' => true,
            'mensaje' => "Asistencia registrada exitosamente para {$inscripcion->nombre_completo}.",
            'participante' => [
                'id' => $inscripcion->id,
                'nombre_completo' => $inscripcion->nombre_completo,
                'dni' => $inscripcion->dni,
                'sesiones_asistidas' => $inscripcion->sesiones_asistidas,
                'porcentaje_asistencia' => $inscripcion->porcentaje_asistencia,
                'estado' => $inscripcion->estado,
            ],
        ]);
    }

    /**
     * Registra permanencia de entrada y salida en auditorio con pistola lectora de DNI.
     */
    public function registrarPermanenciaAuditorio(
        GuardarAsistenciaPermanenciaRequest $solicitud,
        Curso $curso,
        ServicioAsistencia $servicioAsistencia,
    ): JsonResponse {
        $datosValidados = $solicitud->validated();

        if ($curso->actaEstaCerrada()) {
            return response()->json([
                'exito' => false,
                'mensaje' => 'No se puede registrar asistencia porque el acta oficial del curso está cerrada.',
            ], 422);
        }

        $codigoLimpio = trim((string) $datosValidados['codigo']);
        $inscripcion = $this->buscarInscripcionActiva($curso, $codigoLimpio);

        if (! $inscripcion) {
            return response()->json([
                'exito' => false,
                'mensaje' => "No se encontró ningún participante inscrito en este curso con el DNI o código '{$codigoLimpio}'.",
            ], 404);
        }

        $resultado = $servicioAsistencia->registrarPermanencia(
            $curso,
            $inscripcion,
            (int) $datosValidados['numero_sesion'],
            $datosValidados['accion'] ?? 'auto',
            'escaner_dni_auditorio',
            Auth::id(),
        );

        $inscripcion->refresh();
        /** @var RegistroAsistencia $registro */
        $registro = $resultado['registro'];
        $accionRealizada = $resultado['accion_realizada'];
        $mensaje = match ($accionRealizada) {
            'entrada' => "¡Marcación de ENTRADA registrada para {$inscripcion->nombre_completo}!",
            'salida' => "¡Marcación de SALIDA registrada para {$inscripcion->nombre_completo}!",
            'duplicada' => "Marcación duplicada: {$inscripcion->nombre_completo} ya cuenta con este registro en la sesión.",
            default => "Marcación procesada para {$inscripcion->nombre_completo}.",
        };

        return response()->json([
            'exito' => $accionRealizada !== 'duplicada',
            'accion_realizada' => $accionRealizada,
            'mensaje' => $mensaje,
            'participante' => [
                'id' => $inscripcion->id,
                'nombre_completo' => $inscripcion->nombre_completo,
                'dni' => $inscripcion->dni,
                'unidad_organica' => $inscripcion->unidad_organica ?: 'Sin área asignada',
                'cargo' => $inscripcion->cargo ?: 'Participante',
                'sesiones_asistidas' => $inscripcion->sesiones_asistidas,
                'porcentaje_asistencia' => $inscripcion->porcentaje_asistencia,
                'estado' => $inscripcion->estado,
                'hora_entrada' => $registro->hora_entrada?->format('H:i:s'),
                'hora_salida' => $registro->hora_salida?->format('H:i:s'),
                'minutos_asistidos' => $registro->minutos_asistidos,
            ],
        ]);
    }

    private function buscarInscripcionActiva(Curso $curso, string $identificador): ?Inscripcion
    {
        return $curso->inscripciones()
            ->where(function ($consulta) use ($identificador): void {
                $consulta->where('dni', $identificador)
                    ->orWhere('codigo_credencial', $identificador);
            })
            ->where('estado', '!=', EstadoInscripcion::Cancelado->value)
            ->first();
    }
}

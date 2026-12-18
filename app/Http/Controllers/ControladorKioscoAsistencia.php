<?php

namespace App\Http\Controllers;

use App\Http\Requests\Asistencia\GuardarMarcaKioscoRequest;
use App\Http\Requests\Asistencia\JustificarAusenciaSesionRequest;
use App\Http\Requests\Asistencia\SincronizarMarcasKioscoRequest;
use App\Models\Curso;
use App\Models\Inscripcion;
use App\Models\MarcaAsistencia;
use App\Services\ServicioPermanenciaAsistencia;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ControladorKioscoAsistencia extends Controller
{
    public function __construct(private readonly ServicioPermanenciaAsistencia $servicioPermanencia) {}

    /**
     * Pantalla de kiosco para la puerta del auditorio.
     */
    public function mostrar(Request $solicitud, Curso $curso, int $sesion): Response
    {
        Gate::authorize('gestionarAsistencia', $curso);

        $modoInicial = $solicitud->query('modo') === MarcaAsistencia::TIPO_SALIDA
            ? MarcaAsistencia::TIPO_SALIDA
            : MarcaAsistencia::TIPO_ENTRADA;

        return Inertia::render('asistencia/Kiosco', [
            'curso' => [
                'id' => $curso->id,
                'codigo' => $curso->codigo,
                'titulo' => $curso->titulo,
                'total_sesiones' => max(1, (int) ($curso->total_sesiones ?: 4)),
                'acta_cerrada' => $curso->actaEstaCerrada(),
            ],
            'padron' => $this->servicioPermanencia->padronSesion($curso, $sesion),
            'modo_inicial' => $modoInicial,
        ]);
    }

    /**
     * Registra una marca de ingreso o salida en tiempo real.
     */
    public function guardarMarca(GuardarMarcaKioscoRequest $solicitud, Curso $curso, int $sesion): JsonResponse
    {
        $datosValidados = $solicitud->validated();

        $resultado = $this->servicioPermanencia->registrarMarca(
            $curso,
            $sesion,
            (string) $datosValidados['identificador'],
            (string) $datosValidados['tipo'],
            (string) ($datosValidados['origen'] ?? MarcaAsistencia::ORIGEN_LECTOR_DNI),
            $solicitud->user()?->id,
        );

        $codigoHttp = match ($resultado['resultado']) {
            ServicioPermanenciaAsistencia::RESULTADO_INGRESO => 201,
            ServicioPermanenciaAsistencia::RESULTADO_ASISTIDA, ServicioPermanenciaAsistencia::RESULTADO_PARCIAL => 200,
            ServicioPermanenciaAsistencia::RESULTADO_DUPLICADA => 409,
            default => 422,
        };

        return response()->json($resultado, $codigoHttp);
    }

    /**
     * Sincroniza las marcaciones que el kiosco almacenó sin conexión en IndexedDB.
     */
    public function sincronizarMarcas(SincronizarMarcasKioscoRequest $solicitud, Curso $curso, int $sesion): JsonResponse
    {
        $datosValidados = $solicitud->validated();

        /** @var list<array{uuid_cliente: string, identificador: string, tipo: string, origen?: string|null, capturado_en: string}> $marcas */
        $marcas = $datosValidados['marcas'];

        return response()->json([
            'resultados' => $this->servicioPermanencia->sincronizarMarcas($curso, $sesion, $marcas, $solicitud->user()?->id),
        ]);
    }

    /**
     * Padrón en vivo de la sesión (presentes, en sala, ausentes y no inscritos).
     */
    public function padron(Curso $curso, int $sesion): JsonResponse
    {
        Gate::authorize('gestionarAsistencia', $curso);

        return response()->json($this->servicioPermanencia->padronSesion($curso, $sesion));
    }

    /**
     * Cierra la sesión marcando como sin_salida a quienes solo registraron ingreso.
     */
    public function cerrar(Request $solicitud, Curso $curso, int $sesion): JsonResponse
    {
        Gate::authorize('gestionarAsistencia', $curso);

        $cantidadSinSalida = $this->servicioPermanencia->cerrarSesion($curso, $sesion, $solicitud->user()?->id);

        return response()->json([
            'exito' => true,
            'sin_salida' => $cantidadSinSalida,
            'mensaje' => $cantidadSinSalida > 0
                ? "Sesión {$sesion} cerrada. {$cantidadSinSalida} participante(s) quedaron «Sin salida»."
                : "Sesión {$sesion} cerrada. Todos los ingresos tienen marca de salida.",
        ]);
    }

    /**
     * Justifica una sesión en estado sin_salida registrando motivo, usuario y hora.
     */
    public function justificar(
        JustificarAusenciaSesionRequest $solicitud,
        Curso $curso,
        int $sesion,
        Inscripcion $inscripcion,
    ): JsonResponse {
        $datosValidados = $solicitud->validated();

        $usuarioId = $solicitud->user()?->id;
        abort_if($usuarioId === null, 403);

        $registro = $this->servicioPermanencia->justificar(
            $curso,
            $inscripcion,
            $sesion,
            trim((string) $datosValidados['motivo']),
            $usuarioId,
        );

        return response()->json([
            'exito' => true,
            'mensaje' => "Sesión {$sesion} justificada para {$inscripcion->nombre_completo}.",
            'justificado_en' => $registro->justificado_en?->toIso8601String(),
        ]);
    }
}

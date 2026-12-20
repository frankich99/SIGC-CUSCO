<?php

namespace App\Http\Controllers;

use App\Enums\EstadoInscripcion;
use App\Models\Inscripcion;
use App\Models\Usuario;
use App\Services\ServicioCertificado;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ControladorSgd extends Controller
{
    /**
     * Consulta interoperable para el Sistema de Gestión Documental (SGD) Cero Papel.
     */
    public function legajoServidor(Request $solicitud, string $dni): JsonResponse
    {
        $usuario = $solicitud->user();
        $esAdmin = $usuario instanceof Usuario && $usuario->esAdmin();
        $esDocente = $usuario instanceof Usuario && $usuario->esDocente();
        $tokenConfigurado = (string) config('services.sigc.sgd_token', '');
        $tokenRecibido = (string) ($solicitud->bearerToken() ?: $solicitud->header('X-SGD-Token', ''));
        $tieneTokenValido = $tokenConfigurado !== '' && $tokenRecibido !== '' && hash_equals($tokenConfigurado, $tokenRecibido);

        if (! $esAdmin && ! $esDocente && ! $tieneTokenValido) {
            return response()->json([
                'exito' => false,
                'mensaje' => 'No autorizado para consultar el legajo SGD del servidor.',
            ], 401);
        }

        $dniLimpio = trim($dni);
        if (! preg_match('/^\d{8}$/', $dniLimpio)) {
            return response()->json([
                'exito' => false,
                'mensaje' => 'El DNI debe contener exactamente 8 dígitos.',
            ], 422);
        }

        $soloCursosDocente = $esDocente && ! $esAdmin && ! $tieneTokenValido;

        $inscripciones = Inscripcion::with(['curso.docente:id,name,paterno,materno'])
            ->where('dni', $dniLimpio)
            ->where('estado', '!=', EstadoInscripcion::Cancelado->value)
            ->whereNotNull('codigo_certificado')
            ->whereNotNull('hash_certificado')
            ->when($soloCursosDocente, fn ($consulta) => $consulta->whereHas(
                'curso',
                fn ($subconsulta) => $subconsulta->where('docente_id', $usuario->id),
            ))
            ->latest('id')
            ->get()
            ->filter(fn (Inscripcion $inscripcion): bool => ServicioCertificado::verificarFirma($inscripcion))
            ->values();

        $totalHoras = (int) $inscripciones->sum(fn (Inscripcion $elemento): int => (int) ($elemento->curso->horas ?: 0));

        return response()->json([
            'exito' => true,
            'institucion' => 'Municipalidad Distrital de San Jerónimo',
            'sistema' => 'SIGC-CUSCO Interoperabilidad SGD Cero Papel',
            'dni' => $dniLimpio,
            'nombre_servidor' => $inscripciones->first()?->nombre_completo,
            'unidad_organica' => $inscripciones->first()?->unidad_organica,
            'cargo' => $inscripciones->first()?->cargo,
            'total_horas_acreditadas' => $totalHoras,
            'cantidad_certificados' => $inscripciones->count(),
            'registros' => $inscripciones->map(fn (Inscripcion $elemento): array => [
                'codigo_certificado' => $elemento->codigo_certificado,
                'hash_certificado' => $elemento->hash_certificado,
                'codigo_curso' => $elemento->curso->codigo,
                'titulo_curso' => $elemento->curso->titulo,
                'codigo_pdp' => $elemento->curso->codigo_pdp,
                'horas' => $elemento->curso->horas,
                'nota_final' => $elemento->nota_final,
                'emitido_en' => $elemento->certificado_emitido_en?->toIso8601String(),
                'url_verificacion' => route('certificados.indice', ['codigo' => $elemento->codigo_certificado]),
            ]),
        ]);
    }
}

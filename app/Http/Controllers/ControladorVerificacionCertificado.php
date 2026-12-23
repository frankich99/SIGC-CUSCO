<?php

namespace App\Http\Controllers;

use App\Enums\EstadoInscripcion;
use App\Http\Requests\VerificarIntegridadCertificadoRequest;
use App\Models\Inscripcion;
use App\Models\Usuario;
use App\Services\ServicioCertificado;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ControladorVerificacionCertificado extends Controller
{
    /**
     * Renderiza el portal público de consulta y verificación de certificados digitales.
     */
    public function portal(Request $solicitud): InertiaResponse
    {
        $dniCrudo = $solicitud->query('dni', '');
        $codigoCrudo = $solicitud->query('codigo', $solicitud->query('code', ''));
        $firmaCruda = $solicitud->query('sig', '');

        return Inertia::render('certificados/Indice', [
            'dni_inicial' => is_string($dniCrudo) ? trim($dniCrudo) : '',
            'codigo_inicial' => is_string($codigoCrudo) ? trim($codigoCrudo) : '',
            'firma_inicial' => is_string($firmaCruda) ? trim($firmaCruda) : '',
        ]);
    }

    /**
     * Redirección desde código corto de verificación hacia el portal sin exponer el DNI en la URL.
     */
    public function redireccionVerificar(Request $solicitud, string $codigo): RedirectResponse
    {
        $firmaCruda = $solicitud->query('sig', '');
        $firma = is_string($firmaCruda) ? trim($firmaCruda) : '';

        return redirect()->route('certificados.indice', array_filter([
            'codigo' => $codigo,
            'sig' => $firma !== '' ? $firma : null,
        ]));
    }

    /**
     * Consulta pública y validación criptográfica HMAC-SHA-256 por DNI o código de certificado.
     */
    public function consultar(Request $solicitud): JsonResponse
    {
        $dniCrudo = $solicitud->query('dni', '');
        $codigoCrudo = $solicitud->query('codigo', $solicitud->query('code', ''));
        $firmaCruda = $solicitud->query('sig', '');

        $dni = is_string($dniCrudo) ? trim($dniCrudo) : '';
        $codigo = is_string($codigoCrudo) ? trim($codigoCrudo) : '';
        $firmaQr = is_string($firmaCruda) ? trim($firmaCruda) : '';

        if (! empty($codigo)) {
            $unica = Inscripcion::with(['curso.docente:id,name,paterno,materno', 'curso.configuracionCertificado', 'curso.materiales'])
                ->where('codigo_certificado', $codigo)
                ->where('estado', '!=', EstadoInscripcion::Cancelado->value)
                ->whereNotNull('codigo_certificado')
                ->whereNotNull('hash_certificado')
                ->whereNotNull('certificado_emitido_en')
                ->first();

            if (! $unica) {
                return response()->json([
                    'exito' => false,
                    'mensaje' => 'No se encontró ningún certificado emitido con el código proporcionado.',
                    'registros' => [],
                ], 404);
            }

            if (! ServicioCertificado::verificarFirma($unica)) {
                return response()->json([
                    'exito' => false,
                    'firma_valida' => false,
                    'mensaje' => 'El certificado encontrado no supera la verificación criptográfica HMAC-SHA256.',
                    'registros' => [],
                ], 422);
            }

            $firmaQrValida = $firmaQr === '' ? null : ServicioCertificado::verificarFirmaQr($unica, $firmaQr);
            if ($firmaQrValida === false) {
                return response()->json([
                    'exito' => false,
                    'firma_valida' => false,
                    'firma_qr_valida' => false,
                    'mensaje' => 'El token criptográfico del código QR escaneado es inválido o fue alterado.',
                    'registros' => [],
                ], 422);
            }

            $usuario = $solicitud->user();
            $esPersonalCurso = $usuario instanceof Usuario
                && $usuario->hasVerifiedEmail()
                && ($usuario->esAdmin() || ($usuario->esDocente() && $unica->curso->docente_id === $usuario->id));
            $esDueno = $usuario instanceof Usuario
                && $usuario->hasVerifiedEmail()
                && $unica->usuario_id === $usuario->id;
            $puedeVerSensibles = $esPersonalCurso || $esDueno;

            $configuracion = $unica->curso->configuracionCertificado;
            $mostrarDniConfigurado = $configuracion ? $configuracion->mostrar_dni_alumno : true;
            $ocultarDni = ! $puedeVerSensibles || ! $mostrarDniConfigurado;

            $datosCertificado = ServicioCertificado::obtenerDatosCertificado(
                $unica,
                $puedeVerSensibles,
                $ocultarDni,
                $puedeVerSensibles || $firmaQrValida === true,
            );
            if (! $puedeVerSensibles) {
                $datosCertificado['firma_qr'] = '';
            }

            return response()->json([
                'exito' => true,
                'dni' => $ocultarDni ? ServicioCertificado::enmascararDni($unica->dni) : $unica->dni,
                'firma_qr_valida' => $firmaQrValida,
                'nombre_estudiante' => $unica->nombre_completo,
                'registros' => [$datosCertificado],
            ]);
        }

        if (! preg_match('/^\d{8}$/', $dni)) {
            return response()->json([
                'exito' => false,
                'mensaje' => 'Ingrese un número de DNI válido de 8 dígitos.',
                'registros' => [],
            ], 422);
        }

        $inscripciones = Inscripcion::with(['curso.docente:id,name,paterno,materno', 'curso.configuracionCertificado', 'curso.materiales'])
            ->where('dni', $dni)
            ->where('estado', '!=', 'cancelado')
            ->whereNotNull('codigo_certificado')
            ->whereNotNull('hash_certificado')
            ->whereNotNull('certificado_emitido_en')
            ->latest('id')
            ->get()
            ->filter(fn (Inscripcion $inscripcion): bool => ServicioCertificado::verificarFirma($inscripcion))
            ->values();

        if ($solicitud->boolean('solo_verificar')) {
            $primera = $inscripciones->first();

            return response()->json([
                'exito' => true,
                'dni' => $dni,
                'tiene_registros' => $primera !== null,
                'nombre_estudiante' => $primera?->nombre_completo,
            ]);
        }

        $usuario = $solicitud->user();

        return response()->json([
            'exito' => true,
            'dni' => $dni,
            'nombre_estudiante' => $inscripciones->first()?->nombre_completo,
            'registros' => $inscripciones->map(function (Inscripcion $inscripcion) use ($usuario): array {
                $puedeVerSensibles = $usuario instanceof Usuario
                    && $usuario->hasVerifiedEmail()
                    && (
                        $usuario->esAdmin()
                        || ($usuario->esDocente() && $inscripcion->curso->docente_id === $usuario->id)
                        || $inscripcion->usuario_id === $usuario->id
                    );
                $configuracion = $inscripcion->curso->configuracionCertificado;
                $mostrarDniConfigurado = $configuracion ? $configuracion->mostrar_dni_alumno : true;
                $ocultarDni = ! $puedeVerSensibles || ! $mostrarDniConfigurado;

                $datos = ServicioCertificado::obtenerDatosCertificado(
                    $inscripcion,
                    $puedeVerSensibles,
                    $ocultarDni,
                    $puedeVerSensibles,
                );
                if (! $puedeVerSensibles) {
                    $datos['firma_qr'] = '';
                }

                return $datos;
            }),
        ]);
    }

    /**
     * Verifica la integridad criptográfica de un código y hash proporcionados.
     */
    public function verificarIntegridad(VerificarIntegridadCertificadoRequest $solicitud): JsonResponse
    {
        $datosValidados = $solicitud->validated();

        $codigo = trim((string) $datosValidados['codigo_certificado']);
        $inscripcion = Inscripcion::with(['curso'])
            ->where('codigo_certificado', $codigo)
            ->where('estado', '!=', EstadoInscripcion::Cancelado->value)
            ->whereNotNull('codigo_certificado')
            ->whereNotNull('hash_certificado')
            ->whereNotNull('certificado_emitido_en')
            ->first();

        if (! $inscripcion) {
            return response()->json([
                'exito' => false,
                'verificado' => false,
                'firma_valida' => false,
                'mensaje' => 'No existe ningún certificado oficial emitido y vigente con ese código.',
            ], 404);
        }

        $firmaValida = ServicioCertificado::verificarFirma($inscripcion);
        $hashCoincide = true;

        if (! empty($datosValidados['hash_certificado'])) {
            $hashCoincide = hash_equals(
                strtolower((string) $inscripcion->hash_certificado),
                strtolower((string) $datosValidados['hash_certificado']),
            );
        }

        $verificado = $firmaValida && $hashCoincide;

        return response()->json([
            'exito' => true,
            'verificado' => $verificado,
            'firma_valida' => $firmaValida,
            'hash_coincide' => $hashCoincide,
            'codigo_certificado' => $inscripcion->codigo_certificado,
            'hash_certificado' => $verificado ? $inscripcion->hash_certificado : null,
            'codigo_curso' => $inscripcion->curso->codigo,
            'nombre_estudiante' => $inscripcion->nombre_completo,
            'titulo_curso' => $inscripcion->curso->titulo,
            'issued_at' => $inscripcion->certificado_emitido_en?->format('d/m/Y'),
            'mensaje' => $verificado
                ? 'La autenticidad e integridad criptográfica HMAC-SHA-256 del certificado fueron verificadas con éxito.'
                : 'Advertencia: la huella criptográfica no coincide con el registro oficial del servidor.',
        ], $verificado ? 200 : 422);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use App\Services\ServicioCodigoVerificacionCorreo;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ControladorVerificacionCorreo extends Controller
{
    public function verificarCodigo(
        Request $solicitud,
        ServicioCodigoVerificacionCorreo $servicio,
    ): RedirectResponse {
        /** @var Usuario $usuario */
        $usuario = $solicitud->user();

        if ($usuario->hasVerifiedEmail()) {
            return redirect()->intended(route('panel', absolute: false));
        }

        $datos = $solicitud->validate([
            'codigo' => ['required', 'string', 'regex:/^\d{6}$/'],
        ], [
            'codigo.required' => 'Ingresa el código de verificación de 6 dígitos.',
            'codigo.regex' => 'El código debe contener exactamente 6 dígitos numéricos.',
        ]);

        $resultado = $servicio->verificar($usuario, (string) $datos['codigo']);

        if (! $resultado['valido']) {
            $mensaje = match ($resultado['motivo'] ?? 'invalido') {
                'expirado' => 'El código ha expirado o no existe. Solicita un nuevo código de verificación.',
                'bloqueado' => 'Se superó el número máximo de intentos permitidos. Solicita un nuevo código de verificación.',
                'correo_modificado' => 'Tu correo cambió después de emitir el código. Solicita un nuevo código de verificación.',
                default => 'El código ingresado es incorrecto. Te quedan '.($resultado['intentos_restantes'] ?? 0).' intento(s).',
            };

            return back()->withErrors(['codigo' => $mensaje]);
        }

        if ($usuario->markEmailAsVerified()) {
            event(new Verified($usuario));
        }

        return redirect()
            ->intended(route('panel', absolute: false).'?verified=1')
            ->with('success', '¡Correo electrónico verificado correctamente!');
    }
}

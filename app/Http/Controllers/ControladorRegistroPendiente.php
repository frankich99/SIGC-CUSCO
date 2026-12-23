<?php

namespace App\Http\Controllers;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Notifications\NotificacionCodigoVerificacionCorreo;
use App\Services\ServicioRegistroPendiente;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class ControladorRegistroPendiente extends Controller
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Valida el formulario de registro, almacena el registro pendiente SOLO en caché
     * (sin guardar en users) y envía un código de 6 dígitos al correo ingresado.
     */
    public function registrar(Request $solicitud, ServicioRegistroPendiente $servicio): RedirectResponse
    {
        $input = $solicitud->all();

        foreach (['dni', 'paterno', 'materno'] as $campoOpcional) {
            if (array_key_exists($campoOpcional, $input) && is_string($input[$campoOpcional])) {
                $valorLimpio = trim($input[$campoOpcional]);
                $input[$campoOpcional] = $valorLimpio !== '' ? $valorLimpio : null;
            }
        }

        if (isset($input['email']) && is_string($input['email'])) {
            $input['email'] = mb_strtolower(trim($input['email']));
        }

        Validator::make($input, [
            ...$this->profileRules(),
            'paterno' => ['nullable', 'string', 'max:100'],
            'materno' => ['nullable', 'string', 'max:100'],
            'password' => $this->passwordRules(),
        ], [
            'dni.regex' => 'El DNI debe contener exactamente 8 dígitos numéricos.',
            'dni.unique' => 'Este DNI ya se encuentra registrado en el sistema.',
            'email.unique' => 'Este correo electrónico ya se encuentra registrado en el sistema.',
        ])->validate();

        $tokenAnterior = $solicitud->session()->get(ServicioRegistroPendiente::CLAVE_SESION);
        if (is_string($tokenAnterior) && $tokenAnterior !== '') {
            $servicio->cancelar($tokenAnterior);
        }

        $pendiente = $servicio->iniciar([
            'name' => trim((string) $input['name']),
            'paterno' => isset($input['paterno']) && is_string($input['paterno']) ? $input['paterno'] : null,
            'materno' => isset($input['materno']) && is_string($input['materno']) ? $input['materno'] : null,
            'email' => (string) $input['email'],
            'dni' => isset($input['dni']) && is_string($input['dni']) ? $input['dni'] : null,
            'password' => (string) $input['password'],
        ]);

        $solicitud->session()->put(ServicioRegistroPendiente::CLAVE_SESION, $pendiente['token']);

        $this->enviarCodigoCorreo($pendiente['email'], $pendiente['codigo'], $pendiente['name'], $solicitud);

        return redirect()->route('registro.verificar');
    }

    /**
     * Muestra la pantalla de verificación de código para registros aún no guardados en BD.
     */
    public function mostrarVerificacion(Request $solicitud, ServicioRegistroPendiente $servicio): Response|RedirectResponse
    {
        $token = $solicitud->session()->get(ServicioRegistroPendiente::CLAVE_SESION);

        if (! is_string($token) || $token === '') {
            return redirect()->route('register');
        }

        $resumen = $servicio->obtenerResumen($token);

        if ($resumen === null) {
            $solicitud->session()->forget(ServicioRegistroPendiente::CLAVE_SESION);

            return redirect()->route('register')->with(
                'warning',
                'Tu código de registro expiró. Vuelve a completar tus datos para recibir uno nuevo.',
            );
        }

        return Inertia::render('auth/VerifyEmail', [
            'status' => $solicitud->session()->get('status'),
            'correoUsuario' => $resumen['email'],
            'errorEnvioCorreo' => $solicitud->session()->get('error_envio_correo'),
            'modoRegistroPendiente' => true,
        ]);
    }

    /**
     * Valida el código de 6 dígitos; solo si es correcto crea la cuenta verificada e inicia sesión.
     */
    public function verificar(Request $solicitud, ServicioRegistroPendiente $servicio): RedirectResponse
    {
        $token = $solicitud->session()->get(ServicioRegistroPendiente::CLAVE_SESION);

        if (! is_string($token) || $token === '') {
            return redirect()->route('register')->with(
                'warning',
                'No encontramos un registro pendiente activo. Vuelve a intentarlo.',
            );
        }

        $datos = $solicitud->validate([
            'codigo' => ['required', 'string', 'regex:/^\d{6}$/'],
        ], [
            'codigo.required' => 'Ingresa el código de verificación de 6 dígitos.',
            'codigo.regex' => 'El código debe contener exactamente 6 dígitos numéricos.',
        ]);

        $resultado = $servicio->verificarYCrearUsuario($token, (string) $datos['codigo']);

        if (! $resultado['valido'] || ! isset($resultado['usuario'])) {
            $motivo = $resultado['motivo'] ?? 'invalido';

            if ($motivo === 'expirado' || $motivo === 'bloqueado') {
                $solicitud->session()->forget(ServicioRegistroPendiente::CLAVE_SESION);

                $mensaje = $motivo === 'bloqueado'
                    ? 'Se superó el máximo de intentos fallidos. Tu correo quedó libre para registrarte nuevamente.'
                    : 'El código expiró. Tu correo quedó libre para registrarte nuevamente.';

                return redirect()->route('register')->withErrors(['email' => $mensaje]);
            }

            if ($motivo === 'duplicado') {
                $solicitud->session()->forget(ServicioRegistroPendiente::CLAVE_SESION);

                return redirect()->route('register')->withErrors([
                    'email' => 'Este correo o DNI ya fue registrado en otra sesión.',
                ]);
            }

            return back()->withErrors([
                'codigo' => 'El código ingresado es incorrecto. Te quedan '.($resultado['intentos_restantes'] ?? 0).' intento(s).',
            ]);
        }

        $solicitud->session()->forget(ServicioRegistroPendiente::CLAVE_SESION);
        Auth::login($resultado['usuario']);
        $solicitud->session()->regenerate();

        return redirect()
            ->intended(route('panel', absolute: false).'?verified=1')
            ->with('success', '¡Cuenta creada y correo verificado exitosamente!');
    }

    /**
     * Reenvía un nuevo código de 6 dígitos para el registro pendiente sin escribir en users.
     */
    public function reenviar(Request $solicitud, ServicioRegistroPendiente $servicio): RedirectResponse
    {
        $token = $solicitud->session()->get(ServicioRegistroPendiente::CLAVE_SESION);

        if (! is_string($token) || $token === '') {
            return redirect()->route('register');
        }

        $nuevo = $servicio->reenviarCodigo($token);

        if ($nuevo === null) {
            $solicitud->session()->forget(ServicioRegistroPendiente::CLAVE_SESION);

            return redirect()->route('register')->with(
                'warning',
                'El registro pendiente expiró. Completa el formulario nuevamente.',
            );
        }

        $enviado = $this->enviarCodigoCorreo($nuevo['email'], $nuevo['codigo'], $nuevo['name'], $solicitud);

        return $enviado
            ? back()->with('status', 'verification-link-sent')
            : back();
    }

    /**
     * Cancela el registro pendiente y limpia caché + sesión para que el correo quede libre.
     */
    public function cancelar(Request $solicitud, ServicioRegistroPendiente $servicio): RedirectResponse
    {
        $token = $solicitud->session()->pull(ServicioRegistroPendiente::CLAVE_SESION);

        if (is_string($token) && $token !== '') {
            $servicio->cancelar($token);
        }

        return redirect()->route('register');
    }

    private function enviarCodigoCorreo(string $correo, string $codigo, string $nombre, Request $solicitud): bool
    {
        try {
            Notification::route('mail', $correo)->notify(
                new NotificacionCodigoVerificacionCorreo($codigo, $nombre),
            );

            return true;
        } catch (Throwable $excepcion) {
            Log::error('Fallo SMTP al enviar código de verificación de registro pendiente.', [
                'email' => $correo,
                'error' => $excepcion->getMessage(),
            ]);

            $mensaje = app()->hasDebugModeEnabled()
                ? 'No se pudo enviar el correo desde el servidor SMTP. Revisa tu conexión o la configuración MAIL_* en .env.'
                : 'No pudimos enviar el código de verificación en este momento. Intenta reenviarlo en unos instantes.';

            $solicitud->session()->flash('error_envio_correo', $mensaje);

            return false;
        }
    }
}

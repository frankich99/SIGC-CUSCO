<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Fortify;
use Symfony\Component\HttpFoundation\Response;

class NormalizarCredencialesAuth
{
    /**
     * Rechaza con error de validación (422 JSON / redirect con errores) los campos
     * de credenciales no textuales (p. ej. arreglos `email[]=foo`) antes de que
     * Fortify ejecute operaciones de cadena como Str::lower().
     *
     * @param  Closure(Request): (Response)  $siguiente
     */
    public function handle(Request $solicitud, Closure $siguiente): Response
    {
        if (
            ! $solicitud->isMethod('POST')
            || ! $solicitud->is(
                'login',
                'register',
                'forgot-password',
                'reset-password',
                'two-factor-challenge',
                'user/confirm-password',
                'user/confirmed-two-factor-authentication',
            )
        ) {
            return $siguiente($solicitud);
        }

        $campos = array_values(array_unique([
            Fortify::username(),
            'name',
            'email',
            'dni',
            'password',
            'password_confirmation',
            'token',
            'code',
            'recovery_code',
        ]));

        $errores = [];

        foreach ($campos as $campo) {
            $valor = $solicitud->input($campo);

            if ($valor !== null && ! is_string($valor)) {
                $errores[$campo] = __('Invalid credential format.');
            }
        }

        if ($errores !== []) {
            throw ValidationException::withMessages($errores);
        }

        return $siguiente($solicitud);
    }
}

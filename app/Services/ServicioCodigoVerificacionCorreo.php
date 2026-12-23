<?php

namespace App\Services;

use App\Models\Usuario;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class ServicioCodigoVerificacionCorreo
{
    public const int LONGITUD_CODIGO = 6;

    public const int MINUTOS_EXPIRACION = 15;

    public const int MAX_INTENTOS = 5;

    /**
     * Genera y almacena el hash de un nuevo código de 6 dígitos para el usuario.
     */
    public function emitir(Usuario $usuario): string
    {
        $codigo = str_pad((string) random_int(0, 999999), self::LONGITUD_CODIGO, '0', STR_PAD_LEFT);
        $correo = mb_strtolower(trim($usuario->getEmailForVerification()));
        $expiraEn = now()->addMinutes(self::MINUTOS_EXPIRACION);

        Cache::put($this->claveCache($usuario), [
            'hash' => $this->generarHash($usuario, $correo, $codigo),
            'email' => $correo,
            'intentos' => 0,
            'expira_en' => $expiraEn->getTimestamp(),
        ], $expiraEn);

        return $codigo;
    }

    /**
     * Valida un código de verificación contra el hash almacenado del usuario.
     *
     * @return array{valido: bool, motivo?: 'expirado'|'bloqueado'|'correo_modificado'|'invalido', intentos_restantes?: int}
     */
    public function verificar(Usuario $usuario, string $codigo): array
    {
        $clave = $this->claveCache($usuario);
        /** @var array{hash?: string, email?: string, intentos?: int, expira_en?: int}|null $registro */
        $registro = Cache::get($clave);

        if (! is_array($registro) || ! isset($registro['hash'], $registro['expira_en'])) {
            return ['valido' => false, 'motivo' => 'expirado'];
        }

        if (now()->getTimestamp() > (int) $registro['expira_en']) {
            Cache::forget($clave);

            return ['valido' => false, 'motivo' => 'expirado'];
        }

        $correoActual = mb_strtolower(trim($usuario->getEmailForVerification()));

        if (($registro['email'] ?? '') !== $correoActual) {
            Cache::forget($clave);

            return ['valido' => false, 'motivo' => 'correo_modificado'];
        }

        $intentos = (int) ($registro['intentos'] ?? 0);

        if ($intentos >= self::MAX_INTENTOS) {
            Cache::forget($clave);

            return ['valido' => false, 'motivo' => 'bloqueado'];
        }

        $codigoLimpio = trim($codigo);
        $hashGuardado = (string) $registro['hash'];
        $coincide = str_starts_with($hashGuardado, '$2y$')
            ? Hash::check($codigoLimpio, $hashGuardado)
            : hash_equals($hashGuardado, $this->generarHash($usuario, $correoActual, $codigoLimpio));

        if (! $coincide) {
            $intentos++;

            if ($intentos >= self::MAX_INTENTOS) {
                Cache::forget($clave);

                return ['valido' => false, 'motivo' => 'bloqueado'];
            }

            $segundosRestantes = max(1, (int) $registro['expira_en'] - now()->getTimestamp());
            $registro['intentos'] = $intentos;
            Cache::put($clave, $registro, now()->addSeconds($segundosRestantes));

            return [
                'valido' => false,
                'motivo' => 'invalido',
                'intentos_restantes' => self::MAX_INTENTOS - $intentos,
            ];
        }

        Cache::forget($clave);

        return ['valido' => true];
    }

    public function limpiar(Usuario $usuario): void
    {
        Cache::forget($this->claveCache($usuario));
    }

    private function claveCache(Usuario $usuario): string
    {
        return 'verificacion_correo_codigo:'.$usuario->getKey();
    }

    private function generarHash(Usuario $usuario, string $correo, string $codigo): string
    {
        return hash_hmac(
            'sha256',
            "{$usuario->getKey()}|".mb_strtolower(trim($correo)).'|'.trim($codigo),
            (string) config('app.key'),
        );
    }
}

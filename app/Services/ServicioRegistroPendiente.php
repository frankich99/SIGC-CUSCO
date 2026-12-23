<?php

namespace App\Services;

use App\Enums\RolUsuario;
use App\Models\Usuario;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ServicioRegistroPendiente
{
    public const string CLAVE_SESION = 'registro_pendiente_token';

    public const int LONGITUD_CODIGO = 6;

    public const int MINUTOS_EXPIRACION = 15;

    public const int MAX_INTENTOS = 5;

    /**
     * Guarda un registro pendiente en caché (SIN insertar en la tabla users) y devuelve token + código.
     *
     * @param  array{name: string, paterno: ?string, materno: ?string, email: string, dni: ?string, password: string}  $datos
     * @return array{token: string, codigo: string, email: string, name: string}
     */
    public function iniciar(array $datos): array
    {
        $token = bin2hex(random_bytes(24));
        $codigo = $this->generarCodigo();
        $expiraEn = now()->addMinutes(self::MINUTOS_EXPIRACION);

        Cache::put($this->claveCache($token), [
            'name' => $datos['name'],
            'paterno' => $datos['paterno'],
            'materno' => $datos['materno'],
            'email' => $datos['email'],
            'dni' => $datos['dni'],
            'password_hash' => Hash::make($datos['password']),
            'codigo_hash' => $this->generarHashCodigo($token, $codigo),
            'intentos' => 0,
            'expira_en' => $expiraEn->getTimestamp(),
        ], $expiraEn);

        return [
            'token' => $token,
            'codigo' => $codigo,
            'email' => $datos['email'],
            'name' => $datos['name'],
        ];
    }

    /**
     * Obtiene los datos públicos de un registro pendiente vigente.
     *
     * @return array{name: string, email: string, dni: ?string, expira_en: int}|null
     */
    public function obtenerResumen(string $token): ?array
    {
        $registro = $this->leerRegistroVigente($token);

        if ($registro === null) {
            return null;
        }

        return [
            'name' => (string) $registro['name'],
            'email' => (string) $registro['email'],
            'dni' => isset($registro['dni']) && is_string($registro['dni']) ? $registro['dni'] : null,
            'expira_en' => (int) $registro['expira_en'],
        ];
    }

    /**
     * Emite un nuevo código de 6 dígitos para el registro pendiente y reinicia el contador de intentos.
     *
     * @return array{codigo: string, email: string, name: string}|null
     */
    public function reenviarCodigo(string $token): ?array
    {
        $registro = $this->leerRegistroVigente($token);

        if ($registro === null) {
            return null;
        }

        $codigo = $this->generarCodigo();
        $expiraEn = now()->addMinutes(self::MINUTOS_EXPIRACION);
        $registro['codigo_hash'] = $this->generarHashCodigo($token, $codigo);
        $registro['intentos'] = 0;
        $registro['expira_en'] = $expiraEn->getTimestamp();

        Cache::put($this->claveCache($token), $registro, $expiraEn);

        return [
            'codigo' => $codigo,
            'email' => (string) $registro['email'],
            'name' => (string) $registro['name'],
        ];
    }

    /**
     * Valida el código y, únicamente si coincide, crea la cuenta verificada en la base de datos.
     *
     * @return array{valido: bool, usuario?: Usuario, motivo?: 'expirado'|'bloqueado'|'invalido'|'duplicado', intentos_restantes?: int}
     */
    public function verificarYCrearUsuario(string $token, string $codigo): array
    {
        $clave = $this->claveCache($token);
        $registro = $this->leerRegistroVigente($token);

        if ($registro === null) {
            return ['valido' => false, 'motivo' => 'expirado'];
        }

        $intentos = (int) ($registro['intentos'] ?? 0);

        if ($intentos >= self::MAX_INTENTOS) {
            Cache::forget($clave);

            return ['valido' => false, 'motivo' => 'bloqueado'];
        }

        $codigoLimpio = trim($codigo);
        $hashGuardado = (string) $registro['codigo_hash'];
        $coincide = str_starts_with($hashGuardado, '$2y$')
            ? Hash::check($codigoLimpio, $hashGuardado)
            : hash_equals($hashGuardado, $this->generarHashCodigo($token, $codigoLimpio));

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

        /** @var Usuario|null $usuarioCreado */
        $usuarioCreado = DB::transaction(function () use ($registro): ?Usuario {
            $email = (string) $registro['email'];
            $dni = isset($registro['dni']) && is_string($registro['dni']) ? $registro['dni'] : null;

            $existeCorreo = Usuario::query()
                ->where('email', $email)
                ->lockForUpdate()
                ->exists();

            if ($existeCorreo) {
                return null;
            }

            if ($dni !== null) {
                $existeDni = Usuario::query()
                    ->where('dni', $dni)
                    ->lockForUpdate()
                    ->exists();

                if ($existeDni) {
                    return null;
                }
            }

            $usuario = new Usuario;
            $usuario->forceFill([
                'name' => (string) $registro['name'],
                'paterno' => isset($registro['paterno']) && is_string($registro['paterno']) ? $registro['paterno'] : null,
                'materno' => isset($registro['materno']) && is_string($registro['materno']) ? $registro['materno'] : null,
                'email' => $email,
                'dni' => $dni,
                'rol' => RolUsuario::Participante,
                'password' => (string) $registro['password_hash'],
                'email_verified_at' => now(),
            ]);
            $usuario->save();

            return $usuario;
        });

        Cache::forget($clave);

        if (! $usuarioCreado instanceof Usuario) {
            return ['valido' => false, 'motivo' => 'duplicado'];
        }

        event(new Verified($usuarioCreado));

        return [
            'valido' => true,
            'usuario' => $usuarioCreado,
        ];
    }

    public function cancelar(string $token): void
    {
        Cache::forget($this->claveCache($token));
    }

    /**
     * @return array<string, mixed>|null
     */
    private function leerRegistroVigente(string $token): ?array
    {
        $clave = $this->claveCache($token);
        /** @var array<string, mixed>|null $registro */
        $registro = Cache::get($clave);

        if (! is_array($registro) || ! isset($registro['email'], $registro['password_hash'], $registro['codigo_hash'], $registro['expira_en'])) {
            return null;
        }

        if (now()->getTimestamp() > (int) $registro['expira_en']) {
            Cache::forget($clave);

            return null;
        }

        return $registro;
    }

    private function generarCodigo(): string
    {
        return str_pad((string) random_int(0, 999999), self::LONGITUD_CODIGO, '0', STR_PAD_LEFT);
    }

    private function claveCache(string $token): string
    {
        return 'registro_pendiente:'.$token;
    }

    private function generarHashCodigo(string $token, string $codigo): string
    {
        return hash_hmac('sha256', "{$token}|".trim($codigo), (string) config('app.key'));
    }
}

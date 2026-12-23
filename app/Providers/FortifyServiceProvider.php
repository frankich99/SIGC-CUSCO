<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Models\Curso;
use App\Models\Usuario;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Support\Timebox;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->configurarAcciones();
        $this->configurarVistas();
        $this->configurarLimitadoresTasa();
        $this->configurarLimitadoresRutasFortify();
        $this->configurarAutenticacion();
    }

    private function configurarAutenticacion(): void
    {
        Fortify::authenticateUsing(function (Request $solicitud): ?Usuario {
            $valorIdentificador = $solicitud->input(Fortify::username(), '');
            $valorContrasena = $solicitud->input('password', '');

            $identificador = is_string($valorIdentificador) ? mb_strtolower(trim($valorIdentificador)) : '';
            $contrasena = is_string($valorContrasena) ? $valorContrasena : '';

            if ($identificador === '' || $contrasena === '') {
                return null;
            }

            /** @var Usuario|null $usuarioAutenticado */
            $usuarioAutenticado = (new Timebox)->call(function (Timebox $timebox) use ($identificador, $contrasena): ?Usuario {
                $consulta = Usuario::query();

                if (preg_match('/^\d{8}$/', $identificador) === 1) {
                    $consulta->where('dni', $identificador);
                } elseif (str_contains($identificador, '@')) {
                    $consulta->where('email', $identificador);
                } else {
                    $consulta->where('email', $identificador)->orWhere('dni', $identificador);
                }

                $usuario = $consulta->first();

                if (! $usuario instanceof Usuario || ! Hash::check($contrasena, $usuario->password)) {
                    return null;
                }

                if (Hash::needsRehash($usuario->password)) {
                    $usuario->forceFill([
                        'password' => Hash::make($contrasena),
                    ])->saveQuietly();
                }

                $timebox->returnEarly();

                return $usuario;
            }, 300000);

            return $usuarioAutenticado;
        });
    }

    private function configurarAcciones(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);
    }

    private function configurarVistas(): void
    {
        Fortify::loginView(function (Request $solicitud) {
            $correoQuery = $solicitud->query('email');
            $correoInicial = is_string($correoQuery) ? mb_strtolower(trim($correoQuery)) : '';

            return Inertia::render('auth/Login', [
                'canResetPassword' => Features::enabled(Features::resetPasswords()),
                'status' => $solicitud->session()->get('status'),
                'emailInicial' => $correoInicial !== '' ? $correoInicial : null,
            ]);
        });

        Fortify::resetPasswordView(fn (Request $solicitud) => Inertia::render('auth/ResetPassword', [
            'email' => $solicitud->email,
            'token' => $solicitud->route('token'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $solicitud) => Inertia::render('auth/ForgotPassword', [
            'status' => $solicitud->session()->get('status'),
        ]));

        Fortify::verifyEmailView(fn (Request $solicitud) => Inertia::render('auth/VerifyEmail', [
            'status' => $solicitud->session()->get('status'),
            'correoUsuario' => $solicitud->user()?->email,
            'errorEnvioCorreo' => $solicitud->session()->get('error_envio_correo')
                ?? ($solicitud->user() !== null ? Cache::pull("auth:error_correo:{$solicitud->user()->getKey()}") : null),
        ]));

        Fortify::registerView(function (Request $solicitud) {
            $correoQuery = $solicitud->query('email');
            $dniQuery = $solicitud->query('dni');
            $correoInicial = is_string($correoQuery) && filter_var(trim($correoQuery), FILTER_VALIDATE_EMAIL)
                ? mb_strtolower(trim($correoQuery))
                : null;
            $dniInicial = is_string($dniQuery) && preg_match('/^\d{8}$/', trim($dniQuery)) === 1
                ? trim($dniQuery)
                : null;

            return Inertia::render('auth/Register', [
                'passwordRules' => Password::defaults()->toPasswordRulesString(),
                'emailInicial' => $correoInicial,
                'dniInicial' => $dniInicial,
            ]);
        });

        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/TwoFactorChallenge'));

        Fortify::confirmPasswordView(fn () => Inertia::render('auth/ConfirmPassword'));
    }

    private function configurarLimitadoresTasa(): void
    {
        RateLimiter::for('two-factor', function (Request $solicitud) {
            return Limit::perMinute(5)->by((string) ($solicitud->session()->get('login.id') ?: $solicitud->ip()));
        });

        RateLimiter::for('login', function (Request $solicitud): array {
            $valorIdentificador = $solicitud->input(Fortify::username(), '');
            $identificador = is_string($valorIdentificador) ? trim($valorIdentificador) : '';
            $ip = (string) $solicitud->ip();
            $clave = Str::transliterate(Str::lower($identificador).'|'.$ip);

            return [
                Limit::perMinute(5)->by($clave),
                Limit::perMinute(20)->by('login-ip|'.$ip),
            ];
        });

        RateLimiter::for('password-confirm', function (Request $solicitud): Limit {
            $usuarioId = (string) ($solicitud->user()?->getAuthIdentifier() ?? 'invitado');

            return Limit::perMinute(6)->by('password-confirm|'.$usuarioId.'|'.(string) $solicitud->ip());
        });

        RateLimiter::for('forgot-password', function (Request $solicitud): Limit {
            $valorCorreo = $solicitud->input(Fortify::email(), '');
            $correo = is_string($valorCorreo) ? mb_strtolower(trim($valorCorreo)) : '';

            return Limit::perMinute(5)->by('forgot-password|'.(string) $solicitud->ip().'|'.$correo);
        });

        RateLimiter::for('passkeys', function (Request $solicitud) {
            $credencialId = $solicitud->input('credential.id');
            $claveCredencial = is_string($credencialId) && $credencialId !== ''
                ? $credencialId
                : $solicitud->session()->getId();

            return Limit::perMinute(10)->by($claveCredencial.'|'.$solicitud->ip());
        });

        RateLimiter::for('inscripcion-publica', function (Request $solicitud) {
            $cursoParam = $solicitud->route('curso');
            $cursoClave = $cursoParam instanceof Curso ? (string) $cursoParam->getKey() : (string) $cursoParam;

            return Limit::perMinute(10)->by(
                $solicitud->ip().'|'.$cursoClave,
            );
        });

        RateLimiter::for('consulta-dni', function (Request $solicitud) {
            return [
                Limit::perMinute(15)->by((string) $solicitud->ip()),
                Limit::perHour(60)->by('dni-hora|'.(string) $solicitud->ip()),
            ];
        });
    }

    private function configurarLimitadoresRutasFortify(): void
    {
        $this->app->booted(function (): void {
            $rutas = Route::getRoutes();

            if ($rutas instanceof RouteCollection) {
                $rutas->refreshNameLookups();
            }

            $limitaciones = [
                'password.confirm.store' => 'throttle:password-confirm',
                'password.email' => 'throttle:forgot-password',
                'passkey.destroy' => 'throttle:passkeys',
            ];

            foreach ($limitaciones as $nombreRuta => $middleware) {
                $ruta = $rutas->getByName($nombreRuta);

                if ($ruta !== null) {
                    $actuales = (array) ($ruta->action['middleware'] ?? []);

                    if (! in_array($middleware, $actuales, true)) {
                        $ruta->middleware($middleware);
                    }
                }
            }
        });
    }
}

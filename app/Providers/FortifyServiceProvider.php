<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Models\Curso;
use App\Models\Usuario;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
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
        $this->configurarAutenticacion();
    }

    private function configurarAutenticacion(): void
    {
        Fortify::authenticateUsing(function (Request $solicitud) {
            $identificador = trim((string) $solicitud->input('email', ''));
            $contrasena = (string) $solicitud->input('password', '');

            if ($identificador === '' || $contrasena === '') {
                return null;
            }

            $usuario = Usuario::where('email', $identificador)
                ->orWhere('dni', $identificador)
                ->first();

            if ($usuario && Hash::check($contrasena, $usuario->password)) {
                return $usuario;
            }

            return null;
        });
    }

    private function configurarAcciones(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);
    }

    private function configurarVistas(): void
    {
        Fortify::loginView(fn (Request $solicitud) => Inertia::render('auth/Login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'status' => $solicitud->session()->get('status'),
        ]));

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
        ]));

        Fortify::registerView(fn () => Inertia::render('auth/Register', [
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]));

        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/TwoFactorChallenge'));

        Fortify::confirmPasswordView(fn () => Inertia::render('auth/ConfirmPassword'));
    }

    private function configurarLimitadoresTasa(): void
    {
        RateLimiter::for('two-factor', function (Request $solicitud) {
            return Limit::perMinute(5)->by($solicitud->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $solicitud) {
            $identificador = trim((string) $solicitud->input(Fortify::username(), ''));
            $clave = Str::transliterate(Str::lower($identificador).'|'.$solicitud->ip());

            return Limit::perMinute(5)->by($clave);
        });

        RateLimiter::for('passkeys', function (Request $solicitud) {
            return Limit::perMinute(10)->by(
                ($solicitud->input('credential.id') ?: $solicitud->session()->getId()).'|'.$solicitud->ip(),
            );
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
}

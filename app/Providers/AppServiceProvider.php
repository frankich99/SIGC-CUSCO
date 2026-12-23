<?php

namespace App\Providers;

use App\Contracts\ServicioConsultaDni;
use App\Models\Curso;
use App\Models\Inscripcion;
use App\Models\Usuario;
use App\Policies\PoliticaCurso;
use App\Policies\PoliticaInscripcion;
use App\Policies\PoliticaUsuario;
use App\Services\Dni\ServicioDniPeruDevs;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Http\Client\Factory as HttpClientFactory;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\NotPwnedVerifier;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ServicioConsultaDni::class, ServicioDniPeruDevs::class);

        $this->app->singleton(
            UncompromisedVerifier::class,
            fn (Application $app): UncompromisedVerifier => new NotPwnedVerifier(
                $app->make(HttpClientFactory::class),
                3,
            ),
        );
    }

    public function boot(): void
    {
        Gate::policy(Curso::class, PoliticaCurso::class);
        Gate::policy(Inscripcion::class, PoliticaInscripcion::class);
        Gate::policy(Usuario::class, PoliticaUsuario::class);

        Event::listen(Verified::class, function (Verified $evento): void {
            if ($evento->user instanceof Usuario) {
                $evento->user->vincularInscripcionesPorDni();
            }
        });

        $this->configurarValoresPorDefecto();
        $this->configurarProxiesConfiables();
        $this->configurarCorreosEnEspanol();
    }

    protected function configurarProxiesConfiables(): void
    {
        $proxiesConfiables = trim((string) config('app.trusted_proxies', ''));
        if ($proxiesConfiables === '') {
            return;
        }

        TrustProxies::at(
            $proxiesConfiables === '*'
                ? '*'
                : array_values(array_filter(array_map('trim', explode(',', $proxiesConfiables)))),
        );
    }

    protected function configurarValoresPorDefecto(): void
    {
        Date::use(CarbonImmutable::class);

        $zonaHoraria = (string) config('app.timezone', 'America/Lima');
        date_default_timezone_set($zonaHoraria);
        Carbon::setLocale('es');
        CarbonImmutable::setLocale('es');
        setlocale(LC_TIME, 'es_PE.utf8', 'es_PE', 'es_ES', 'es');

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    protected function configurarCorreosEnEspanol(): void
    {
        VerifyEmail::toMailUsing(function (object $notificable, string $url): MailMessage {
            $nombre = $notificable instanceof Usuario
                ? $notificable->name
                : (isset($notificable->name) ? (string) $notificable->name : 'Usuario');

            return (new MailMessage)
                ->subject('Verifica tu correo electrónico - '.config('app.name'))
                ->greeting("¡Hola, {$nombre}!")
                ->line('Gracias por registrarte en el Sistema Integral de Gestión de Capacitaciones de la Municipalidad Distrital de San Jerónimo (SIGC-MDSJ).')
                ->line('Haz clic en el siguiente botón para confirmar tu dirección de correo:')
                ->action('Verificar Correo Electrónico', $url)
                ->line('Si no creaste una cuenta en el sistema, puedes ignorar este mensaje.')
                ->salutation("Saludos cordiales,\n".config('app.name'));
        });

        ResetPassword::toMailUsing(function (CanResetPassword $notificable, string $token): MailMessage {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notificable->getEmailForPasswordReset(),
            ], false));

            return (new MailMessage)
                ->subject('Restablecer contraseña - '.config('app.name'))
                ->greeting('¡Hola!')
                ->line('Recibiste este correo porque se solicitó restablecer la contraseña de tu cuenta.')
                ->action('Restablecer Contraseña', $url)
                ->line('Este enlace expirará en '.config('auth.passwords.'.config('auth.defaults.passwords').'.expire').' minutos.')
                ->line('Si no solicitaste este cambio, puedes ignorar este mensaje.')
                ->salutation("Saludos cordiales,\n".config('app.name'));
        });
    }
}

<?php

namespace App\Models;

use App\Enums\RolUsuario;
use App\Notifications\NotificacionCodigoVerificacionCorreo;
use App\Notifications\NotificacionRestablecerContrasena;
use App\Services\ServicioCodigoVerificacionCorreo;
use Database\Factories\UsuarioFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use SensitiveParameter;
use Throwable;

/**
 * @property int $id
 * @property string|null $dni
 * @property string $name
 * @property string|null $paterno
 * @property string|null $materno
 * @property string $email
 * @property RolUsuario|string $rol
 * @property string|null $unidad_organica
 * @property string|null $cargo
 * @property string|null $regimen_laboral
 * @property string|null $telefono
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $nombre_completo
 */
#[Fillable(['dni', 'name', 'paterno', 'materno', 'email', 'unidad_organica', 'cargo', 'regimen_laboral', 'telefono', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class Usuario extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UsuarioFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    protected $table = 'users';

    /**
     * @var list<string>
     */
    protected $appends = ['nombre_completo'];

    protected static function newFactory(): UsuarioFactory
    {
        return UsuarioFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'rol' => RolUsuario::class,
        ];
    }

    /**
     * Determina si el usuario es el Super Administrador (propietario con acceso total).
     */
    public function esSuperAdmin(): bool
    {
        return $this->rol === RolUsuario::SuperAdmin || $this->rol === 'superadmin';
    }

    /**
     * Determina si el usuario tiene rol de administrador o super administrador.
     */
    public function esAdmin(): bool
    {
        return $this->esSuperAdmin() || $this->rol === RolUsuario::Admin || $this->rol === 'admin';
    }

    /**
     * Determina si el usuario es docente o instructor.
     */
    public function esDocente(): bool
    {
        return $this->rol === RolUsuario::Docente || $this->rol === 'docente';
    }

    /**
     * Determina si el usuario es participante o alumno.
     */
    public function esParticipante(): bool
    {
        return $this->rol === RolUsuario::Participante || $this->rol === 'participante';
    }

    /**
     * Envía la notificación de restablecimiento de contraseña de forma asíncrona cuando hay cola activa.
     *
     * @param  string  $token
     */
    public function sendPasswordResetNotification(#[SensitiveParameter] $token): void
    {
        $this->notifyNow(new NotificacionRestablecerContrasena($token));
    }

    /**
     * Genera un código de 6 dígitos y envía la notificación de verificación por correo.
     * Si el envío o encolado falla, lo registra y notifica de forma segura sin lanzar HTTP 500.
     */
    public function sendEmailVerificationNotification(): void
    {
        $codigo = app(ServicioCodigoVerificacionCorreo::class)->emitir($this);

        try {
            $this->notifyNow(new NotificacionCodigoVerificacionCorreo($codigo));
        } catch (Throwable $excepcion) {
            Log::error('Fallo al enviar código de verificación de correo.', [
                'usuario_id' => $this->id,
                'email' => $this->email,
                'mailer' => config('mail.default'),
                'host' => config('mail.mailers.smtp.host'),
                'excepcion' => $excepcion::class,
                'error' => $excepcion->getMessage(),
            ]);

            $mensaje = app()->hasDebugModeEnabled()
                ? 'No se pudo enviar el correo desde el servidor SMTP. Verifica MAIL_USERNAME y la contraseña de aplicación de Gmail en .env.'
                : 'No pudimos enviar el código de verificación en este momento. Intenta reenviarlo en unos instantes.';

            if (app()->bound('session') && app('session')->isStarted()) {
                session()->flash('error_envio_correo', $mensaje);
            }

            if ($this->getKey() !== null) {
                Cache::put("auth:error_correo:{$this->getKey()}", $mensaje, now()->addMinutes(2));
            }
        }
    }

    /**
     * Vincula automáticamente las inscripciones previas sin cuenta asociada
     * únicamente cuando el correo está verificado y coincide con el correo de la inscripción
     * (previene el secuestro de inscripciones ajenas mediante DNI no verificado).
     */
    public function vincularInscripcionesPorDni(): int
    {
        if (empty($this->dni) || empty($this->email) || ! $this->hasVerifiedEmail()) {
            return 0;
        }

        return Inscripcion::query()
            ->whereNull('usuario_id')
            ->where('dni', $this->dni)
            ->whereRaw('LOWER(correo) = ?', [mb_strtolower(trim($this->email))])
            ->update(['usuario_id' => $this->id]);
    }

    /**
     * Alinea la llave foránea por defecto con la tabla users (requerido por PasskeyAuthenticatable::passkeys(),
     * cuya migración y modelo Passkey usan user_id; las relaciones de dominio especifican su FK explícitamente).
     */
    public function getForeignKey(): string
    {
        return 'user_id';
    }

    /**
     * Inscripciones del usuario como participante.
     *
     * @return HasMany<Inscripcion, $this>
     */
    public function inscripciones(): HasMany
    {
        return $this->hasMany(Inscripcion::class, 'usuario_id');
    }

    /**
     * Cursos dictados por el usuario como docente responsable.
     *
     * @return HasMany<Curso, $this>
     */
    public function cursosDictados(): HasMany
    {
        return $this->hasMany(Curso::class, 'docente_id');
    }

    /**
     * Solicitudes de ascenso de rol enviadas por el usuario.
     *
     * @return HasMany<SolicitudRol, $this>
     */
    public function solicitudesRol(): HasMany
    {
        return $this->hasMany(SolicitudRol::class, 'usuario_id');
    }

    /**
     * Obtiene el nombre completo concatenando apellidos paterno y materno.
     */
    public function getNombreCompletoAttribute(): string
    {
        $partes = array_filter([$this->name, $this->paterno, $this->materno]);

        return ! empty($partes) ? implode(' ', $partes) : $this->name;
    }
}

<?php

namespace App\Http\Middleware;

use App\Models\Usuario;
use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Log;
use Inertia\Middleware;
use Throwable;

class HandleInertiaRequests extends Middleware
{
    /**
     * @var string
     */
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'csrf_token' => fn (): string => (string) $request->session()->token(),
            'politica_contrasena' => app()->isProduction()
                ? 'Mínimo 12 caracteres, incluyendo mayúsculas, minúsculas, números y símbolos.'
                : 'Mínimo 8 caracteres.',
            'auth' => [
                'user' => $request->user(),
            ],
            'notificaciones' => fn () => $this->notificacionesCompartidas($request->user()),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'warning' => fn () => $request->session()->get('warning'),
                'info' => fn () => $request->session()->get('info'),
                'message' => fn () => $request->session()->get('message'),
                'status' => fn () => $request->session()->get('status'),
            ],
            'peru' => [
                'pais' => config('peru.country', 'Perú'),
                'codigoPais' => config('peru.country_code', 'PE'),
                'prefijoTelefono' => config('peru.phone_prefix', '+51'),
                'zonaHoraria' => config('peru.timezone', 'America/Lima'),
                'moneda' => config('peru.currency'),
                'institucion' => config('peru.institution'),
                'horaActual' => now()->setTimezone('America/Lima')->format('d/m/Y H:i:s'),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * @return array{no_leidas: int, elementos: list<array<string, mixed>>}
     */
    private function notificacionesCompartidas(?Usuario $usuario): array
    {
        if (! $usuario instanceof Usuario) {
            return [
                'no_leidas' => 0,
                'elementos' => [],
            ];
        }

        try {
            $noLeidas = $usuario->unreadNotifications()->count();
            $elementos = array_values($usuario->notifications()
                ->latest()
                ->take(8)
                ->get()
                ->map(function (DatabaseNotification $notificacion): array {
                    $datos = $notificacion->data;
                    $creadaEn = $notificacion->created_at;
                    $leidaEn = $notificacion->read_at;
                    $creadaLocalizada = $creadaEn instanceof CarbonInterface ? $creadaEn->locale('es') : null;

                    return [
                        'id' => (string) $notificacion->id,
                        'categoria' => (string) ($datos['categoria'] ?? 'aviso'),
                        'titulo' => (string) ($datos['titulo'] ?? 'Notificación'),
                        'mensaje' => (string) ($datos['mensaje'] ?? ''),
                        'curso_id' => $datos['curso_id'] ?? null,
                        'codigo_curso' => (string) ($datos['codigo_curso'] ?? ''),
                        'titulo_curso' => (string) ($datos['titulo_curso'] ?? ''),
                        'url_accion' => (string) ($datos['url_accion'] ?? '/panel'),
                        'leida_en' => $leidaEn instanceof DateTimeInterface ? $leidaEn->format(DateTimeInterface::ATOM) : null,
                        'hace_tiempo' => $creadaLocalizada instanceof CarbonInterface
                            ? $creadaLocalizada->diffForHumans()
                            : '',
                    ];
                })
                ->all());

            return [
                'no_leidas' => $noLeidas,
                'elementos' => $elementos,
            ];
        } catch (Throwable $excepcion) {
            Log::warning('No se pudieron cargar las notificaciones compartidas de Inertia.', [
                'usuario_id' => $usuario->id,
                'error' => $excepcion->getMessage(),
            ]);

            return [
                'no_leidas' => 0,
                'elementos' => [],
            ];
        }
    }
}

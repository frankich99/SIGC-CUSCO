<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class HandleAppearance
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $apariencia = $request->cookie('appearance');
        $aparienciaSegura = is_string($apariencia) && in_array($apariencia, ['light', 'dark', 'system'], true)
            ? $apariencia
            : 'system';

        View::share('appearance', $aparienciaSegura);

        return $next($request);
    }
}

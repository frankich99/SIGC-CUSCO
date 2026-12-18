<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

class ValidarTokenCsrfSinCookie extends PreventRequestForgery
{
    /**
     * Desactiva la emisión de la cookie XSRF-TOKEN sin flag HttpOnly.
     * La protección CSRF sigue activa al 100 % mediante X-CSRF-TOKEN / _token.
     *
     * @var bool
     */
    protected $addHttpCookie = false;
}

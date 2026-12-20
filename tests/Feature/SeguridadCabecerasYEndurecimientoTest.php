<?php

use App\Enums\EstadoCurso;
use App\Enums\EstadoInscripcion;
use App\Http\Middleware\ValidarTokenCsrfSinCookie;
use App\Models\Curso;
use App\Models\Inscripcion;
use App\Models\Usuario;
use App\Notifications\NotificacionParticipanteCurso;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Str;

it('aplica cabeceras de seguridad HTTP y elimina X-Powered-By en rutas públicas y respuestas 404', function (string $ruta, int $estadoEsperado): void {
    $respuesta = $this->get($ruta);

    $respuesta->assertStatus($estadoEsperado);
    $respuesta->assertHeaderMissing('X-Powered-By');
    $respuesta->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    $respuesta->assertHeader('X-Content-Type-Options', 'nosniff');
    $respuesta->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    $respuesta->assertHeader('Cross-Origin-Opener-Policy', 'same-origin');
    $respuesta->assertHeader('Cross-Origin-Resource-Policy', 'same-origin');

    $csp = (string) $respuesta->headers->get('Content-Security-Policy');
    expect($csp)
        ->toContain("default-src 'self'")
        ->toContain("frame-ancestors 'self'")
        ->toContain("object-src 'none'")
        ->toContain("script-src 'self' 'nonce-")
        ->toContain("style-src 'self' 'nonce-")
        ->toContain("style-src-attr 'unsafe-inline'")
        ->not->toContain("script-src 'self' 'unsafe-inline'")
        ->not->toContain("style-src 'self' 'unsafe-inline'");

    $permissionsPolicy = (string) $respuesta->headers->get('Permissions-Policy');
    expect($permissionsPolicy)
        ->toContain('camera=()')
        ->toContain('microphone=()')
        ->toContain('geolocation=()')
        ->toContain('clipboard-write=(self)');
})->with([
    'inicio público' => ['/', 200],
    'catálogo público de cursos' => ['/cursos', 200],
    'horarios públicos' => ['/horarios', 200],
    'portal de certificados' => ['/certificados', 200],
    'recurso inexistente sitemap.xml (404)' => ['/sitemap.xml', 404],
]);

it('inyecta el mismo nonce CSP en las etiquetas inline del documento HTML inicial', function (): void {
    $respuesta = $this->get('/');
    $respuesta->assertOk();

    $csp = (string) $respuesta->headers->get('Content-Security-Policy');
    preg_match("/'nonce-([^']+)'/", $csp, $coincidencias);

    expect($coincidencias)->toHaveCount(2);
    $nonce = $coincidencias[1];

    $html = (string) $respuesta->getContent();
    expect($html)
        ->toContain("<meta name=\"csp-nonce\" content=\"{$nonce}\">")
        ->toContain("<script nonce=\"{$nonce}\">")
        ->toContain("<style nonce=\"{$nonce}\">")
        ->not->toContain('<script>')
        ->not->toContain('<style>');
});

it('emite todas las cookies del servidor con flag HttpOnly y omite la cookie XSRF-TOKEN', function (string $ruta): void {
    $respuesta = $this->get($ruta);
    $respuesta->assertOk();

    $cookies = $respuesta->headers->getCookies();
    expect($cookies)->not->toBeEmpty();

    foreach ($cookies as $cookie) {
        expect($cookie->getName())->not->toBe('XSRF-TOKEN');
        expect($cookie->isHttpOnly())->toBeTrue();
    }
})->with([
    'inicio' => ['/'],
    'cursos' => ['/cursos'],
    'horarios' => ['/horarios'],
    'certificados' => ['/certificados'],
]);

it('rechaza mutaciones POST sin token CSRF válido y acepta X-CSRF-TOKEN sin emitir cookie XSRF-TOKEN', function (): void {
    $respuestaInicial = $this->get('/');
    $respuestaInicial->assertOk();
    $respuestaInicial->assertInertia(fn ($pagina) => $pagina
        ->has('csrf_token'),
    );

    $middlewareCsrf = new class(app(), app('encrypter')) extends ValidarTokenCsrfSinCookie
    {
        protected function runningUnitTests(): bool
        {
            return false;
        }
    };
    expect($middlewareCsrf->shouldAddXsrfTokenCookie())->toBeFalse();

    $sesion = app('session')->driver();
    $sesion->start();
    $tokenCsrf = (string) $sesion->token();
    expect($tokenCsrf)->not->toBe('');

    $solicitudSinToken = Request::create('/cursos', 'POST');
    $solicitudSinToken->setLaravelSession($sesion);

    expect(fn () => $middlewareCsrf->handle(
        $solicitudSinToken,
        fn (): Response => new Response('ok', 200),
    ))->toThrow(TokenMismatchException::class);

    $solicitudConToken = Request::create('/cursos', 'POST');
    $solicitudConToken->setLaravelSession($sesion);
    $solicitudConToken->headers->set('X-CSRF-TOKEN', $tokenCsrf);

    $respuestaValida = $middlewareCsrf->handle(
        $solicitudConToken,
        fn (): Response => new Response('ok', 200),
    );

    expect($respuestaValida->getStatusCode())->toBe(200);
    foreach ($respuestaValida->headers->getCookies() as $cookie) {
        expect($cookie->getName())->not->toBe('XSRF-TOKEN');
    }
});

it('envía Strict-Transport-Security únicamente en peticiones HTTPS seguras', function (): void {
    $respuestaHttp = $this->get('/');
    $respuestaHttp->assertHeaderMissing('Strict-Transport-Security');

    $respuestaHttps = $this->get('https://localhost/');
    $respuestaHttps->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
});

it('sanitiza la cookie appearance contra valores arbitrarios o intentos de inyección', function (): void {
    $payloadMalicioso = "dark';alert(1);//";

    $respuesta = $this->withUnencryptedCookie('appearance', $payloadMalicioso)->get('/');
    $respuesta->assertOk();

    $html = (string) $respuesta->getContent();
    expect($html)
        ->toContain("const appearance = stored || 'system';")
        ->not->toContain('alert(1)');
});

it('acepta los valores permitidos light y dark en la cookie appearance', function (string $tema, bool $esperaClaseOscura): void {
    $respuesta = $this->withUnencryptedCookie('appearance', $tema)->get('/');
    $respuesta->assertOk();

    $html = (string) $respuesta->getContent();
    expect($html)->toContain("const appearance = stored || '{$tema}';");

    if ($esperaClaseOscura) {
        expect($html)->toContain('class="dark"');
    } else {
        expect($html)->not->toContain('class="dark"');
    }
})->with([
    'tema claro' => ['light', false],
    'tema oscuro' => ['dark', true],
]);

it('exige autenticación y correo verificado para acceder al formulario de creación de cursos', function (): void {
    $this->get(route('cursos.crear'))->assertRedirect(route('login'));

    $docenteSinVerificar = Usuario::factory()->docente()->sinVerificar()->create();

    $this->actingAs($docenteSinVerificar)
        ->get(route('cursos.crear'))
        ->assertRedirect(route('verification.notice'));

    $docenteVerificado = Usuario::factory()->docente()->create();

    $this->actingAs($docenteVerificado)
        ->get(route('cursos.crear'))
        ->assertOk();
});

it('neutraliza inyección de fórmulas CSV (CWE-1236) al exportar asistencia y actas incluyendo espacio inicial', function (): void {
    $docente = Usuario::factory()->docente()->create();
    $curso = Curso::factory()->for($docente, 'docente')->create([
        'codigo' => 'SIGC-SEC-01',
        'estado' => EstadoCurso::Abierto,
    ]);

    Inscripcion::factory()->for($curso, 'curso')->create([
        'dni' => '70112233',
        'nombres' => '=CMD|\' /C calc\'!A0',
        'paterno' => '+SUM(1,2)',
        'materno' => 'NORMAL',
        'correo' => '@malicioso@example.com',
        'telefono' => '-999888777',
        'estado' => EstadoInscripcion::Inscrito,
    ]);

    Inscripcion::factory()->for($curso, 'curso')->create([
        'dni' => '70445566',
        'nombres' => 'ANA',
        'paterno' => 'QUISPE',
        'materno' => 'CONDORI',
        'correo' => ' =SUM(1,2)',
        'telefono' => ' +51999111222',
        'codigo_certificado' => ' =HYPERLINK("https://evil.example")',
        'estado' => EstadoInscripcion::Inscrito,
    ]);

    $respuestaAsistencia = $this->actingAs($docente)
        ->get(route('cursos.reportes.asistencia-csv', $curso));

    $respuestaAsistencia->assertOk();
    $contenidoAsistencia = (string) $respuestaAsistencia->getContent();
    expect($contenidoAsistencia)
        ->toContain("\"'=CMD|' /C calc'!A0 +SUM(1,2) NORMAL\"")
        ->toContain("'@malicioso@example.com")
        ->toContain("'-999888777")
        ->toContain("' =SUM(1,2)")
        ->toContain("' +51999111222");

    $respuestaActa = $this->actingAs($docente)
        ->get(route('cursos.reportes.acta-csv', $curso));

    $respuestaActa->assertOk();
    $contenidoActa = (string) $respuestaActa->getContent();
    expect($contenidoActa)
        ->toContain("\"'=CMD|' /C calc'!A0 +SUM(1,2) NORMAL\"")
        ->toContain("'@malicioso@example.com")
        ->toContain("' =SUM(1,2)")
        ->toContain("' =HYPERLINK(\"\"https://evil.example\"\")");
});

it('oculta métricas presupuestales institucionales al rol participante y acota las del docente en el panel', function (): void {
    $docente = Usuario::factory()->docente()->create();
    $otroDocente = Usuario::factory()->docente()->create();
    $participante = Usuario::factory()->create();

    Curso::factory()->for($docente, 'docente')->create([
        'codigo_pdp' => 'PDP-2026-01',
        'presupuesto_asignado' => 25000,
        'presupuesto_ejecutado' => 12000,
    ]);
    Curso::factory()->for($otroDocente, 'docente')->create([
        'codigo_pdp' => 'PDP-2026-02',
        'presupuesto_asignado' => 99999,
        'presupuesto_ejecutado' => 45000,
    ]);

    $respuestaParticipante = $this->actingAs($participante)
        ->get(route('panel'));

    $respuestaParticipante->assertOk();
    $respuestaParticipante->assertInertia(fn ($pagina) => $pagina
        ->where('metricas.cantidad_dictados', 0)
        ->where('metricas_pdp', null)
        ->where('metricas_reporte', null),
    );

    $respuestaDocente = $this->actingAs($docente)
        ->get(route('panel'));

    $respuestaDocente->assertOk();
    $respuestaDocente->assertInertia(fn ($pagina) => $pagina
        ->where('metricas_pdp.presupuesto_asignado', 25000)
        ->where('metricas_pdp.presupuesto_ejecutado', 12000)
        ->where('metricas_reporte.total_participantes', 0),
    );
});

it('excluye inscripciones canceladas asociadas por DNI al listar el catálogo de cursos', function (): void {
    $docente = Usuario::factory()->docente()->create();
    $participante = Usuario::factory()->create(['dni' => '75554433']);
    $cursoCancelado = Curso::factory()->for($docente, 'docente')->create([
        'estado' => EstadoCurso::Abierto,
    ]);

    Inscripcion::factory()->for($cursoCancelado, 'curso')->create([
        'usuario_id' => null,
        'dni' => '75554433',
        'estado' => EstadoInscripcion::Cancelado,
    ]);

    $respuesta = $this->actingAs($participante)->get(route('cursos.indice'));

    $respuesta->assertOk();
    $respuesta->assertInertia(fn ($pagina) => $pagina
        ->where('ids_cursos_inscritos', []),
    );
});

it('comparte en Inertia el conteo total de notificaciones no leídas y limita la lista reciente a 8 elementos', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertInertia(fn ($pagina) => $pagina
            ->where('notificaciones.no_leidas', 0)
            ->where('notificaciones.elementos', []),
        );

    $usuario = Usuario::factory()->create();

    for ($indice = 1; $indice <= 10; $indice++) {
        $usuario->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => NotificacionParticipanteCurso::class,
            'data' => [
                'categoria' => 'aviso',
                'titulo' => "Aviso {$indice}",
                'mensaje' => "Mensaje {$indice}",
                'codigo_curso' => 'SIGC-01',
                'titulo_curso' => 'Curso Demo',
                'url_accion' => '/panel',
            ],
            'read_at' => $indice <= 3 ? now()->subMinutes(10 - $indice) : null,
            'created_at' => now()->subMinutes(20 - $indice),
            'updated_at' => now()->subMinutes(20 - $indice),
        ]);
    }

    $this->actingAs($usuario)
        ->get(route('panel'))
        ->assertOk()
        ->assertInertia(fn ($pagina) => $pagina
            ->where('notificaciones.no_leidas', 7)
            ->has('notificaciones.elementos', 8)
            ->where('notificaciones.elementos.0.titulo', 'Aviso 10'),
        );
});

it('configura la clave integrity por defecto en Vite para Subresource Integrity (SRI)', function (): void {
    $manifest = public_path('build/manifest.json');
    expect(is_file($manifest))->toBeTrue();

    /** @var array<string, array<string, mixed>> $entradas */
    $entradas = json_decode((string) file_get_contents($manifest), true, 512, JSON_THROW_ON_ERROR);

    expect($entradas['resources/js/app.ts']['integrity'] ?? null)
        ->toBeString()
        ->toStartWith('sha384-');
    expect($entradas['resources/css/app.css']['integrity'] ?? null)
        ->toBeString()
        ->toStartWith('sha384-');
});

it('mantiene nulo el nonce CSP de Vite fuera del ciclo de una petición HTTP', function (): void {
    expect(Vite::cspNonce())->toBeNull();
});

it('ancla server.php al directorio public y bloquea dotfiles, archivos .env y traversal', function (): void {
    $archivoServidor = base_path('server.php');
    expect(is_file($archivoServidor))->toBeTrue();

    $codigo = (string) file_get_contents($archivoServidor);
    expect($codigo)
        ->toContain("realpath(__DIR__.'/public')")
        ->toContain("str_starts_with(\$nombreBase, '.')")
        ->toContain("strtolower(\$nombreBase) === 'hot'")
        ->toContain('env|ini|sql|log')
        ->toContain('if ($dentroDePublic && is_file($archivoCandidato))')
        ->toContain("header('Cross-Origin-Resource-Policy: same-origin')")
        ->toContain("require_once \$rutaPublicaReal.DIRECTORY_SEPARATOR.'index.php';");
});

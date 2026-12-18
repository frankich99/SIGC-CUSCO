<?php

use App\Enums\EstadoCurso;
use App\Enums\EstadoInscripcion;
use App\Http\Middleware\ValidarTokenCsrfSinCookie;
use App\Models\Curso;
use App\Models\Inscripcion;
use App\Models\Usuario;
use Illuminate\Support\Facades\Vite;

it('aplica cabeceras de seguridad HTTP y elimina X-Powered-By en rutas públicas y respuestas 404', function (string $ruta, int $estadoEsperado): void {
    $respuesta = $this->get($ruta);

    $respuesta->assertStatus($estadoEsperado);
    $respuesta->assertHeaderMissing('X-Powered-By');
    $respuesta->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    $respuesta->assertHeader('X-Content-Type-Options', 'nosniff');
    $respuesta->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    $respuesta->assertHeader('Cross-Origin-Opener-Policy', 'same-origin');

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

it('protege mutaciones mediante cabecera X-CSRF-TOKEN sincronizada en props de Inertia', function (): void {
    $respuestaInicial = $this->get('/');
    $respuestaInicial->assertOk();
    $respuestaInicial->assertInertia(fn ($pagina) => $pagina
        ->has('csrf_token'),
    );

    $tokenCsrf = (string) session()->token();
    expect($tokenCsrf)->not->toBe('');

    $middlewareCsrf = app(ValidarTokenCsrfSinCookie::class);
    expect($middlewareCsrf->shouldAddXsrfTokenCookie())->toBeFalse();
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

it('exige autenticación y correo verificado para acceder al formulario de creación de cursos', function (): void {
    $this->get(route('cursos.crear'))->assertRedirect(route('login'));

    $docenteSinVerificar = Usuario::factory()->docente()->create([
        'email_verified_at' => null,
    ]);

    $this->actingAs($docenteSinVerificar)
        ->get(route('cursos.crear'))
        ->assertRedirect(route('verification.notice'));

    $docenteVerificado = Usuario::factory()->docente()->create();

    $this->actingAs($docenteVerificado)
        ->get(route('cursos.crear'))
        ->assertOk();
});

it('neutraliza inyección de fórmulas CSV (CWE-1236) al exportar asistencia y actas', function (): void {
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

    $respuestaAsistencia = $this->actingAs($docente)
        ->get(route('cursos.reportes.asistencia-csv', $curso));

    $respuestaAsistencia->assertOk();
    $contenidoAsistencia = (string) $respuestaAsistencia->getContent();
    expect($contenidoAsistencia)
        ->toContain("\"'=CMD|' /C calc'!A0 +SUM(1,2) NORMAL\"")
        ->toContain("'@malicioso@example.com")
        ->toContain("'-999888777");

    $respuestaActa = $this->actingAs($docente)
        ->get(route('cursos.reportes.acta-csv', $curso));

    $respuestaActa->assertOk();
    $contenidoActa = (string) $respuestaActa->getContent();
    expect($contenidoActa)
        ->toContain("\"'=CMD|' /C calc'!A0 +SUM(1,2) NORMAL\"")
        ->toContain("'@malicioso@example.com");
});

it('oculta métricas presupuestales institucionales al rol participante en el panel principal', function (): void {
    $docente = Usuario::factory()->docente()->create();
    $participante = Usuario::factory()->create();

    Curso::factory()->for($docente, 'docente')->create([
        'codigo_pdp' => 'PDP-2026-01',
        'presupuesto_asignado' => 25000,
        'presupuesto_ejecutado' => 12000,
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
    expect(Vite::cspNonce())->toBeNull();
});

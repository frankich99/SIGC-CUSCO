<?php

namespace App\Http\Controllers;

use App\Enums\EstadoAsistencia;
use App\Enums\EstadoCurso;
use App\Enums\EstadoInscripcion;
use App\Enums\RolUsuario;
use App\Enums\UnidadMunicipal;
use App\Http\Requests\ActualizarCursoRequest;
use App\Http\Requests\GuardarCursoRequest;
use App\Models\Curso;
use App\Models\Inscripcion;
use App\Models\Usuario;
use App\Services\GeneradorQrSvg;
use App\Services\ServicioCertificado;
use App\Services\ServicioConfiguracionCertificado;
use App\Services\ServicioNotificacionCurso;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ControladorCurso extends Controller
{
    /**
     * Genera el código QR SVG público de la capacitación.
     */
    public function qrCurso(Curso $curso, GeneradorQrSvg $generadorQr): JsonResponse
    {
        $url = route('cursos.mostrar', $curso);

        return response()->json([
            'url' => $url,
            'svg' => $generadorQr->generar($url, 260),
        ]);
    }

    /**
     * Lista paginada y filtrable del catálogo de capacitaciones.
     */
    public function indice(Request $solicitud): Response
    {
        $busquedaCruda = $solicitud->query('busqueda', $solicitud->query('search'));
        $estadoCrudo = $solicitud->query('estado', $solicitud->query('status', 'todos'));
        $filtros = [
            'busqueda' => is_string($busquedaCruda) ? trim($busquedaCruda) : '',
            'estado' => is_string($estadoCrudo) && trim($estadoCrudo) !== '' ? trim($estadoCrudo) : 'todos',
        ];

        $cursos = Curso::query()
            ->with(['docente:id,name,paterno,materno'])
            ->withCount(['inscripciones' => fn ($consulta) => $consulta->where('estado', '!=', EstadoInscripcion::Cancelado->value)])
            ->filtrar($filtros)
            ->latest('id')
            ->paginate(9)
            ->withQueryString();

        $usuario = $solicitud->user();
        $idsCursosInscritos = [];
        if ($usuario instanceof Usuario) {
            $idsCursosInscritos = Inscripcion::query()
                ->where('usuario_id', $usuario->id)
                ->where('estado', '!=', EstadoInscripcion::Cancelado->value)
                ->pluck('curso_id')
                ->all();
        }

        return Inertia::render('cursos/Indice', [
            'cursos' => $cursos,
            'filtros' => $filtros,
            'estados' => EstadoCurso::opciones(),
            'ids_cursos_inscritos' => $idsCursosInscritos,
            'permisos' => [
                'crear' => $usuario instanceof Usuario ? ($usuario->esAdmin() || $usuario->esDocente()) : false,
            ],
        ]);
    }

    /**
     * Muestra el formulario para crear una nueva capacitación.
     */
    public function crear(Request $solicitud): Response|RedirectResponse
    {
        if (! $solicitud->user()) {
            return redirect()->route('login')->with('warning', 'Inicie sesión como Administrador o Docente para registrar una capacitación.');
        }

        Gate::authorize('crear', Curso::class);

        return Inertia::render('cursos/Crear', [
            'docentes' => $this->opcionesDocentes(),
            'estados' => EstadoCurso::opciones(),
            'codigo_sugerido' => Curso::generarSiguienteCodigo(),
            'unidades_municipales' => UnidadMunicipal::opciones(),
        ]);
    }

    /**
     * Guarda una nueva capacitación en la base de datos.
     */
    public function guardar(GuardarCursoRequest $solicitud): RedirectResponse
    {
        $usuario = $solicitud->user();
        $datosValidados = $solicitud->validated();

        if ($usuario instanceof Usuario && $usuario->esDocente() && ! $usuario->esAdmin()) {
            $datosValidados['docente_id'] = $usuario->id;
        }

        $datosValidados = $this->normalizarDatosDocente($datosValidados);
        $codigoManual = trim((string) ($datosValidados['codigo'] ?? ''));

        if ($codigoManual !== '') {
            $datosValidados['codigo'] = $codigoManual;
            Curso::create($datosValidados);
        } else {
            $maxIntentos = 5;

            for ($intento = 1; $intento <= $maxIntentos; $intento++) {
                try {
                    DB::transaction(function () use ($datosValidados): void {
                        $datos = $datosValidados;
                        $datos['codigo'] = Curso::generarSiguienteCodigo();
                        Curso::create($datos);
                    });

                    break;
                } catch (UniqueConstraintViolationException $excepcion) {
                    if ($intento === $maxIntentos) {
                        throw $excepcion;
                    }
                }
            }
        }

        return redirect()->route('cursos.indice')->with('success', 'Capacitación creada exitosamente.');
    }

    /**
     * Muestra el detalle público o el panel de gestión académica de una capacitación.
     */
    public function mostrar(
        Request $solicitud,
        Curso $curso,
        GeneradorQrSvg $generadorQr,
        ServicioConfiguracionCertificado $servicioConfiguracion,
    ): Response {
        $usuario = $solicitud->user();
        $esPersonalAutorizado = $usuario instanceof Usuario && $usuario->can('gestionarAcademico', $curso);

        $curso->loadCount(['inscripciones' => fn ($consulta) => $consulta->where('estado', '!=', EstadoInscripcion::Cancelado->value)]);

        $camposDocente = $esPersonalAutorizado
            ? 'id,name,paterno,materno,email,rol,dni'
            : 'id,name,paterno,materno';

        $curso->load([
            'docente:'.$camposDocente,
            'materiales',
            'configuracionCertificado',
        ]);

        $miInscripcion = null;

        if ($esPersonalAutorizado) {
            $curso->load([
                'inscripciones' => function ($consulta): void {
                    $consulta->with('registrosAsistencia')->orderBy('paterno')->orderBy('nombres');
                },
                'cerradorActa:id,name,paterno',
                'avisos' => fn ($consulta) => $consulta->with('emisor:id,name,paterno')->latest('enviado_en')->take(25),
            ]);
            $curso->inscripciones->each(function (Inscripcion $inscripcion) use ($curso): void {
                $inscripcion->setRelation('curso', $curso);

                if (! empty($inscripcion->codigo_certificado) && ! empty($inscripcion->hash_certificado)) {
                    $firmaQr = ServicioCertificado::generarFirmaQr($inscripcion);
                    $urlVerificacion = route('certificados.verificar', ['codigo' => $inscripcion->codigo_certificado]).'?sig='.$firmaQr;

                    $inscripcion->setAttribute('qr_certificado_svg', ServicioCertificado::generarQrSvg($urlVerificacion, 220));
                    $inscripcion->setAttribute('url_verificacion_certificado', $urlVerificacion);
                    $inscripcion->setAttribute('firma_qr_certificado', $firmaQr);
                }
            });
        } else {
            // Privacidad (Ley N.° 29733): visitantes y otros alumnos nunca reciben el padrón nominal.
            $curso->setRelation('inscripciones', collect([]));

            if ($usuario instanceof Usuario) {
                $modeloMiInscripcion = Inscripcion::with('registrosAsistencia')
                    ->where('curso_id', $curso->id)
                    ->where('usuario_id', $usuario->id)
                    ->where('estado', '!=', EstadoInscripcion::Cancelado->value)
                    ->first();

                if ($modeloMiInscripcion) {
                    $modeloMiInscripcion->setRelation('curso', $curso);
                    $conteoAsistidas = $modeloMiInscripcion->registrosAsistencia
                        ->whereIn('estado', EstadoAsistencia::valoresContabilizados())
                        ->count();
                    $modeloMiInscripcion->sesiones_asistidas = $conteoAsistidas;

                    $datosCertificado = null;
                    if ($modeloMiInscripcion->estaAprobado() || $modeloMiInscripcion->codigo_certificado) {
                        $datosCertificado = ServicioCertificado::obtenerDatosCertificado($modeloMiInscripcion);
                    }

                    $miInscripcion = [
                        'id' => $modeloMiInscripcion->id,
                        'dni' => $modeloMiInscripcion->dni,
                        'nombres' => $modeloMiInscripcion->nombres,
                        'paterno' => $modeloMiInscripcion->paterno,
                        'materno' => $modeloMiInscripcion->materno,
                        'nombre_completo' => $modeloMiInscripcion->nombre_completo,
                        'correo' => $modeloMiInscripcion->correo,
                        'telefono' => $modeloMiInscripcion->telefono,
                        'estado' => $modeloMiInscripcion->estado,
                        'sesiones_asistidas' => $modeloMiInscripcion->sesiones_asistidas,
                        'porcentaje_asistencia' => $modeloMiInscripcion->porcentaje_asistencia,
                        'nota_final' => $modeloMiInscripcion->nota_final,
                        'codigo_credencial' => $modeloMiInscripcion->codigo_credencial,
                        'qr_credencial_svg' => $generadorQr->generar($modeloMiInscripcion->codigo_credencial, 260),
                        'codigo_certificado' => $modeloMiInscripcion->codigo_certificado,
                        'hash_certificado' => $modeloMiInscripcion->hash_certificado,
                        'certificado_emitido_en' => $modeloMiInscripcion->certificado_emitido_en?->format('d/m/Y'),
                        'certificado' => $datosCertificado,
                    ];

                    $curso->load([
                        'avisos' => fn ($consulta) => $consulta->with('emisor:id,name,paterno')->latest('enviado_en')->take(15),
                    ]);
                }
            }

            if (! $curso->relationLoaded('avisos')) {
                $curso->setRelation('avisos', collect([]));
            }
        }

        $configuracionCertificado = $servicioConfiguracion->resolverParaRenderizar($curso);
        $configuracionPorDefecto = $esPersonalAutorizado ? $servicioConfiguracion->valoresPorDefecto($curso) : null;

        return Inertia::render('cursos/Mostrar', [
            'curso' => $curso,
            'es_personal_autorizado' => $esPersonalAutorizado,
            'mi_inscripcion' => $miInscripcion,
            'modulos' => $configuracionCertificado['modulos'],
            'configuracion_certificado' => $esPersonalAutorizado ? $configuracionCertificado : null,
            'configuracion_certificado_defecto' => $configuracionPorDefecto,
            'qr_ejemplo_svg' => $esPersonalAutorizado ? ServicioCertificado::generarQrSvg(route('certificados.indice'), 220) : null,
            'unidades_municipales' => UnidadMunicipal::opciones(),
            'permisos' => [
                'actualizar' => $usuario?->can('actualizar', $curso) ?? false,
                'eliminar' => $usuario?->can('eliminar', $curso) ?? false,
                'gestionar_inscripciones' => $esPersonalAutorizado,
                'cerrar_acta' => $esPersonalAutorizado,
                'emitir_certificados' => $esPersonalAutorizado,
                'reabrir_acta' => $usuario?->can('reabrirActa', $curso) ?? false,
            ],
        ]);
    }

    /**
     * Muestra el formulario para editar una capacitación.
     */
    public function editar(Curso $curso): Response
    {
        Gate::authorize('actualizar', $curso);

        return Inertia::render('cursos/Editar', [
            'curso' => $curso,
            'docentes' => $this->opcionesDocentes(),
            'estados' => EstadoCurso::opciones(),
            'unidades_municipales' => UnidadMunicipal::opciones(),
        ]);
    }

    /**
     * Actualiza los datos de una capacitación y notifica modificaciones relevantes.
     */
    public function actualizar(
        ActualizarCursoRequest $solicitud,
        Curso $curso,
        ServicioNotificacionCurso $servicioNotificacion,
    ): RedirectResponse {
        $usuario = $solicitud->user();
        $atributosOriginales = $curso->getOriginal();
        $datosValidados = $solicitud->validated();

        if ($usuario instanceof Usuario && ! $usuario->esAdmin()) {
            $datosValidados['docente_id'] = $curso->docente_id;
        }

        if (array_key_exists('codigo', $datosValidados) && trim((string) $datosValidados['codigo']) === '') {
            $datosValidados['codigo'] = $curso->codigo;
        }

        $datosValidados = $this->normalizarDatosDocente($datosValidados);

        $curso->update($datosValidados);
        $servicioNotificacion->notificarCursoModificado($curso->refresh(), $atributosOriginales, $usuario?->id);

        return redirect()->route('cursos.mostrar', $curso)->with('success', 'Capacitación actualizada exitosamente.');
    }

    /**
     * Elimina una capacitación protegiendo cursos con acta cerrada o certificados emitidos.
     */
    public function eliminar(Curso $curso): RedirectResponse
    {
        Gate::authorize('eliminar', $curso);

        DB::transaction(function () use ($curso): void {
            $cursoBloqueado = Curso::query()
                ->whereKey($curso->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($cursoBloqueado->actaEstaCerrada()) {
                throw ValidationException::withMessages([
                    'curso' => 'No se puede eliminar una capacitación con acta oficial cerrada.',
                ]);
            }

            $tieneCertificadosEmitidos = $cursoBloqueado->inscripciones()
                ->where(function ($consulta): void {
                    $consulta->whereNotNull('codigo_certificado')
                        ->orWhereNotNull('certificado_emitido_en');
                })
                ->exists();

            if ($tieneCertificadosEmitidos) {
                throw ValidationException::withMessages([
                    'curso' => 'No se puede eliminar una capacitación con certificados oficiales emitidos.',
                ]);
            }

            $cursoBloqueado->delete();
        });

        return redirect()->route('cursos.indice')->with('success', 'Capacitación eliminada exitosamente.');
    }

    /**
     * @return Collection<int, Usuario>
     */
    private function opcionesDocentes(): Collection
    {
        return Usuario::query()
            ->whereIn('rol', [RolUsuario::SuperAdmin, RolUsuario::Admin, RolUsuario::Docente])
            ->orderBy('name')
            ->get(['id', 'name', 'paterno', 'materno', 'email', 'rol']);
    }

    /**
     * @param  array<string, mixed>  $datosValidados
     * @return array<string, mixed>
     */
    private function normalizarDatosDocente(array $datosValidados): array
    {
        if (empty($datosValidados['docente_id'])) {
            $datosValidados['docente_id'] = null;
        }

        return $datosValidados;
    }
}

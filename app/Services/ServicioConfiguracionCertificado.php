<?php

namespace App\Services;

use App\Models\ConfiguracionCertificado;
use App\Models\Curso;
use App\Models\MaterialCurso;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ServicioConfiguracionCertificado
{
    public const DISCO_ALMACENAMIENTO = 'public';

    /**
     * @var array<string, array{columna: string, limpiar: string, subcarpeta: string}>
     */
    private const CAMPOS_IMAGEN = [
        'imagen_logo' => [
            'columna' => 'ruta_logo',
            'limpiar' => 'limpiar_imagen_logo',
            'subcarpeta' => 'logos',
        ],
        'imagen_fondo' => [
            'columna' => 'ruta_fondo',
            'limpiar' => 'limpiar_imagen_fondo',
            'subcarpeta' => 'fondos',
        ],
        'imagen_firma_docente' => [
            'columna' => 'ruta_firma_docente',
            'limpiar' => 'limpiar_imagen_firma_docente',
            'subcarpeta' => 'firmas',
        ],
        'imagen_firma_director' => [
            'columna' => 'ruta_firma_director',
            'limpiar' => 'limpiar_imagen_firma_director',
            'subcarpeta' => 'firmas',
        ],
    ];

    /**
     * @var list<string>
     */
    public const CAMPOS_VISIBILIDAD = [
        'mostrar_logo_institucion',
        'mostrar_marca_agua',
        'mostrar_sello_oro',
        'mostrar_dni_alumno',
        'mostrar_horas',
        'mostrar_fechas',
        'mostrar_nota',
        'mostrar_asistencia',
        'mostrar_modulos',
        'mostrar_qr',
        'mostrar_hash',
        'mostrar_firma_docente',
        'mostrar_firma_director',
        'mostrar_sellos',
    ];

    /**
     * Extrae módulos curriculares reales desde los materiales o descripción del curso.
     *
     * @return array<int, array{numero: string, titulo: string, horas: string, temas: string}>
     */
    public function extraerModulosTemario(Curso $curso): array
    {
        $curso->loadMissing('materiales');

        $romanos = ['I', 'II', 'III', 'IV', 'V', 'VI'];
        $materiales = $curso->materiales->take(6)->values();

        if ($materiales->isNotEmpty()) {
            $cantidad = $materiales->count();
            $horasPorUnidad = max(2, (int) round(($curso->horas ?: 24) / $cantidad));

            return $materiales->map(function (MaterialCurso $material, int $indice) use ($romanos, $horasPorUnidad): array {
                $numeral = $romanos[$indice] ?? (string) ($indice + 1);
                $temas = trim((string) ($material->descripcion ?? ''));
                if ($temas === '') {
                    $temas = "Desarrollo del recurso {$material->tipo} sobre {$material->titulo}.";
                }

                return [
                    'numero' => "MÓDULO {$numeral}",
                    'titulo' => $material->titulo,
                    'horas' => "{$horasPorUnidad} hrs.",
                    'temas' => $temas,
                ];
            })->all();
        }

        $descripcion = trim((string) ($curso->descripcion ?? ''));
        if ($descripcion !== '') {
            $lineas = preg_split('/\r?\n|(?<=[.;])\s+/', $descripcion) ?: [];
            $limpias = array_values(array_filter(array_map(function (string $elemento): string {
                return trim((string) preg_replace('/^[\-\*\•\d\.\)\s]+/', '', $elemento));
            }, $lineas), fn (string $linea): bool => mb_strlen($linea) >= 12));

            if (count($limpias) >= 2) {
                $fragmentos = array_slice($limpias, 0, 4);
                $horasPorUnidad = max(2, (int) round(($curso->horas ?: 24) / count($fragmentos)));
                $modulos = [];

                foreach ($fragmentos as $indice => $segmento) {
                    $numeral = $romanos[$indice] ?? (string) ($indice + 1);
                    $tituloCorto = mb_strlen($segmento) > 64 ? mb_substr($segmento, 0, 61).'...' : $segmento;

                    $modulos[] = [
                        'numero' => "MÓDULO {$numeral}",
                        'titulo' => $tituloCorto,
                        'horas' => "{$horasPorUnidad} hrs.",
                        'temas' => $segmento,
                    ];
                }

                return $modulos;
            }
        }

        return ServicioCertificado::obtenerModulosCurso($curso);
    }

    /**
     * Genera la configuración base recuperada desde los datos del curso.
     *
     * @return array<string, mixed>
     */
    public function valoresPorDefecto(Curso $curso): array
    {
        $curso->loadMissing(['docente', 'materiales']);

        $institucion = trim((string) ($curso->institucion ?: 'Municipalidad Distrital de San Jerónimo'));
        $modulos = $this->extraerModulosTemario($curso);

        return [
            'etiqueta_documento' => 'CERTIFICADO',
            'texto_subtitulo' => 'DE APROBACIÓN Y COMPETENCIA PROFESIONAL',
            'encabezado_institucion' => $institucion,
            'subencabezado_institucion' => 'Oficina de Capacitación y Desarrollo de Personal',
            'texto_cuerpo' => 'Por haber aprobado satisfactoriamente el evento de capacitación académica institucional organizado por la entidad, cumpliendo con los requisitos de evaluación y asistencia exigidos:',
            'texto_mencion' => 'Acreditación Oficial de Desarrollo de Capacidades',
            'ciudad_emision' => 'Cusco',
            'fecha_emision_manual' => null,
            'nota_pie' => 'Documento emitido bajo estándares académicos y verificación criptográfica permanente SHA-256.',
            'nombre_firmante_docente' => $curso->nombre_docente_mostrar,
            'cargo_firmante_docente' => 'Docente Responsable / Ponente',
            'nombre_firmante_director' => 'Dirección de Capacitación',
            'cargo_firmante_director' => $institucion,
            'color_primario' => '#1a6b8a',
            'color_acento' => '#c99c2e',
            'estilo_borde' => 'clasico',
            'clave_tema_origen' => 'mdsj',
            'url_logo' => '/images/escudo.png',
            'url_fondo' => null,
            'url_firma_docente' => null,
            'url_firma_director' => null,
            'mostrar_logo_institucion' => true,
            'mostrar_marca_agua' => true,
            'mostrar_sello_oro' => true,
            'mostrar_dni_alumno' => true,
            'mostrar_horas' => true,
            'mostrar_fechas' => true,
            'mostrar_nota' => true,
            'mostrar_asistencia' => true,
            'mostrar_modulos' => true,
            'mostrar_qr' => true,
            'mostrar_hash' => true,
            'mostrar_firma_docente' => true,
            'mostrar_firma_director' => true,
            'mostrar_sellos' => true,
            'modulos' => $modulos,
        ];
    }

    /**
     * Resuelve la configuración efectiva de certificado combinando valores guardados y por defecto.
     *
     * @return array<string, mixed>
     */
    public function resolverParaRenderizar(Curso $curso): array
    {
        $curso->loadMissing(['configuracionCertificado', 'materiales', 'docente']);
        $porDefecto = $this->valoresPorDefecto($curso);
        $configuracion = $curso->configuracionCertificado;

        if (! $configuracion) {
            return $porDefecto;
        }

        $resuelta = [
            'etiqueta_documento' => $configuracion->etiqueta_documento ?: $porDefecto['etiqueta_documento'],
            'texto_subtitulo' => $configuracion->texto_subtitulo ?: $porDefecto['texto_subtitulo'],
            'encabezado_institucion' => $configuracion->encabezado_institucion ?: $porDefecto['encabezado_institucion'],
            'subencabezado_institucion' => $configuracion->subencabezado_institucion ?: $porDefecto['subencabezado_institucion'],
            'texto_cuerpo' => $configuracion->texto_cuerpo ?: $porDefecto['texto_cuerpo'],
            'texto_mencion' => $configuracion->texto_mencion ?: $porDefecto['texto_mencion'],
            'ciudad_emision' => $configuracion->ciudad_emision ?: $porDefecto['ciudad_emision'],
            'fecha_emision_manual' => $configuracion->fecha_emision_manual?->format('Y-m-d'),
            'nota_pie' => $configuracion->nota_pie ?: $porDefecto['nota_pie'],
            'nombre_firmante_docente' => $configuracion->nombre_firmante_docente ?: $porDefecto['nombre_firmante_docente'],
            'cargo_firmante_docente' => $configuracion->cargo_firmante_docente ?: $porDefecto['cargo_firmante_docente'],
            'nombre_firmante_director' => $configuracion->nombre_firmante_director ?: $porDefecto['nombre_firmante_director'],
            'cargo_firmante_director' => $configuracion->cargo_firmante_director ?: $porDefecto['cargo_firmante_director'],
            'color_primario' => $configuracion->color_primario ?: $porDefecto['color_primario'],
            'color_acento' => $configuracion->color_acento ?: $porDefecto['color_acento'],
            'estilo_borde' => $configuracion->estilo_borde ?: $porDefecto['estilo_borde'],
            'clave_tema_origen' => $configuracion->clave_tema_origen ?: $porDefecto['clave_tema_origen'],
            'url_logo' => $configuracion->url_logo ?: $porDefecto['url_logo'],
            'url_fondo' => $configuracion->url_fondo,
            'url_firma_docente' => $configuracion->url_firma_docente,
            'url_firma_director' => $configuracion->url_firma_director,
            'modulos' => ! empty($configuracion->modulos_personalizados) ? $configuracion->modulos_personalizados : $porDefecto['modulos'],
        ];

        foreach (self::CAMPOS_VISIBILIDAD as $campo) {
            $resuelta[$campo] = (bool) $configuracion->getAttribute($campo);
        }

        return $resuelta;
    }

    /**
     * Guarda o actualiza de forma aislada la configuración de certificado de un curso.
     *
     * @param  array<string, mixed>  $datosValidados
     * @param  array<string, UploadedFile|null>  $archivos
     */
    public function guardarConfiguracion(Curso $curso, array $datosValidados, array $archivos = []): ConfiguracionCertificado
    {
        return DB::transaction(function () use ($curso, $datosValidados, $archivos): ConfiguracionCertificado {
            $configuracion = $curso->configuracionCertificado()->firstOrNew(['curso_id' => $curso->id]);

            $camposEscalares = [
                'etiqueta_documento',
                'texto_subtitulo',
                'encabezado_institucion',
                'subencabezado_institucion',
                'texto_cuerpo',
                'texto_mencion',
                'ciudad_emision',
                'fecha_emision_manual',
                'nota_pie',
                'nombre_firmante_docente',
                'cargo_firmante_docente',
                'nombre_firmante_director',
                'cargo_firmante_director',
                'color_primario',
                'color_acento',
                'estilo_borde',
                'clave_tema_origen',
                'modulos_personalizados',
            ];

            foreach ($camposEscalares as $campo) {
                if (array_key_exists($campo, $datosValidados)) {
                    $configuracion->setAttribute($campo, $datosValidados[$campo]);
                }
            }

            foreach (self::CAMPOS_VISIBILIDAD as $campo) {
                if (array_key_exists($campo, $datosValidados)) {
                    $configuracion->setAttribute($campo, (bool) $datosValidados[$campo]);
                }
            }

            $disco = Storage::disk(self::DISCO_ALMACENAMIENTO);
            $rutasAEliminarTrasCommit = [];
            $nuevasRutasGuardadas = [];

            try {
                foreach (self::CAMPOS_IMAGEN as $claveEntrada => $metadatos) {
                    $columna = $metadatos['columna'];
                    $claveLimpiar = $metadatos['limpiar'];
                    $rutaAnterior = $configuracion->getAttribute($columna);

                    $archivo = $archivos[$claveEntrada] ?? null;
                    if ($archivo instanceof UploadedFile) {
                        $nuevaRuta = $archivo->store("certificados/cursos/{$curso->id}/{$metadatos['subcarpeta']}", self::DISCO_ALMACENAMIENTO);
                        if (is_string($nuevaRuta) && $nuevaRuta !== '') {
                            $nuevasRutasGuardadas[] = $nuevaRuta;
                        }
                        if (is_string($rutaAnterior) && $rutaAnterior !== '') {
                            $rutasAEliminarTrasCommit[] = $rutaAnterior;
                        }
                        $configuracion->setAttribute($columna, $nuevaRuta);

                        continue;
                    }

                    if (! empty($datosValidados[$claveLimpiar])) {
                        if (is_string($rutaAnterior) && $rutaAnterior !== '') {
                            $rutasAEliminarTrasCommit[] = $rutaAnterior;
                        }
                        $configuracion->setAttribute($columna, null);
                    }
                }

                $configuracion->save();
            } catch (\Throwable $excepcion) {
                foreach ($nuevasRutasGuardadas as $rutaNueva) {
                    if ($disco->exists($rutaNueva)) {
                        $disco->delete($rutaNueva);
                    }
                }

                throw $excepcion;
            }

            if ($rutasAEliminarTrasCommit !== []) {
                DB::afterCommit(static function () use ($disco, $rutasAEliminarTrasCommit): void {
                    foreach ($rutasAEliminarTrasCommit as $rutaAnterior) {
                        if ($disco->exists($rutaAnterior)) {
                            $disco->delete($rutaAnterior);
                        }
                    }
                });
            }

            return $configuracion->fresh() ?? $configuracion;
        });
    }

    /**
     * Restaura textos, ponente, institución y módulos desde los datos actuales del curso.
     */
    public function restablecerDesdeCurso(Curso $curso): ConfiguracionCertificado
    {
        $porDefecto = $this->valoresPorDefecto($curso);

        return $this->guardarConfiguracion($curso, [
            'etiqueta_documento' => $porDefecto['etiqueta_documento'],
            'texto_subtitulo' => $porDefecto['texto_subtitulo'],
            'encabezado_institucion' => $porDefecto['encabezado_institucion'],
            'subencabezado_institucion' => $porDefecto['subencabezado_institucion'],
            'texto_cuerpo' => $porDefecto['texto_cuerpo'],
            'texto_mencion' => $porDefecto['texto_mencion'],
            'ciudad_emision' => $porDefecto['ciudad_emision'],
            'fecha_emision_manual' => null,
            'nota_pie' => $porDefecto['nota_pie'],
            'nombre_firmante_docente' => $porDefecto['nombre_firmante_docente'],
            'cargo_firmante_docente' => $porDefecto['cargo_firmante_docente'],
            'nombre_firmante_director' => $porDefecto['nombre_firmante_director'],
            'cargo_firmante_director' => $porDefecto['cargo_firmante_director'],
            'modulos_personalizados' => $porDefecto['modulos'],
        ]);
    }
}

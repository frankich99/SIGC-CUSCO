<?php

namespace App\Models;

use Database\Factories\ConfiguracionCertificadoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $curso_id
 * @property string $etiqueta_documento
 * @property string|null $texto_subtitulo
 * @property string|null $encabezado_institucion
 * @property string|null $subencabezado_institucion
 * @property string|null $texto_cuerpo
 * @property string|null $texto_mencion
 * @property string $ciudad_emision
 * @property Carbon|null $fecha_emision_manual
 * @property string|null $nota_pie
 * @property string|null $nombre_firmante_docente
 * @property string|null $cargo_firmante_docente
 * @property string|null $nombre_firmante_director
 * @property string|null $cargo_firmante_director
 * @property string $color_primario
 * @property string $color_acento
 * @property string $estilo_borde
 * @property string|null $clave_tema_origen
 * @property string|null $ruta_logo
 * @property string|null $ruta_fondo
 * @property string|null $ruta_firma_docente
 * @property string|null $ruta_firma_director
 * @property bool $mostrar_logo_institucion
 * @property bool $mostrar_marca_agua
 * @property bool $mostrar_sello_oro
 * @property bool $mostrar_dni_alumno
 * @property bool $mostrar_horas
 * @property bool $mostrar_fechas
 * @property bool $mostrar_nota
 * @property bool $mostrar_asistencia
 * @property bool $mostrar_modulos
 * @property bool $mostrar_qr
 * @property bool $mostrar_hash
 * @property bool $mostrar_firma_docente
 * @property bool $mostrar_firma_director
 * @property bool $mostrar_sellos
 * @property array<int, array{numero: string, titulo: string, horas: string, temas: string}>|null $modulos_personalizados
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string|null $url_logo
 * @property-read string|null $url_fondo
 * @property-read string|null $url_firma_docente
 * @property-read string|null $url_firma_director
 * @property-read Curso $curso
 */
class ConfiguracionCertificado extends Model
{
    /** @use HasFactory<ConfiguracionCertificadoFactory> */
    use HasFactory;

    protected $table = 'configuraciones_certificado';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'curso_id',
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
        'ruta_logo',
        'ruta_fondo',
        'ruta_firma_docente',
        'ruta_firma_director',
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
        'modulos_personalizados',
    ];

    /**
     * @var list<string>
     */
    protected $appends = [
        'url_logo',
        'url_fondo',
        'url_firma_docente',
        'url_firma_director',
    ];

    protected static function newFactory(): ConfiguracionCertificadoFactory
    {
        return ConfiguracionCertificadoFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_emision_manual' => 'date:Y-m-d',
            'mostrar_logo_institucion' => 'boolean',
            'mostrar_marca_agua' => 'boolean',
            'mostrar_sello_oro' => 'boolean',
            'mostrar_dni_alumno' => 'boolean',
            'mostrar_horas' => 'boolean',
            'mostrar_fechas' => 'boolean',
            'mostrar_nota' => 'boolean',
            'mostrar_asistencia' => 'boolean',
            'mostrar_modulos' => 'boolean',
            'mostrar_qr' => 'boolean',
            'mostrar_hash' => 'boolean',
            'mostrar_firma_docente' => 'boolean',
            'mostrar_firma_director' => 'boolean',
            'mostrar_sellos' => 'boolean',
            'modulos_personalizados' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Curso, $this>
     */
    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class, 'curso_id');
    }

    public function getUrlLogoAttribute(): ?string
    {
        return self::urlAlmacenamientoPublico($this->ruta_logo);
    }

    public function getUrlFondoAttribute(): ?string
    {
        return self::urlAlmacenamientoPublico($this->ruta_fondo);
    }

    public function getUrlFirmaDocenteAttribute(): ?string
    {
        return self::urlAlmacenamientoPublico($this->ruta_firma_docente);
    }

    public function getUrlFirmaDirectorAttribute(): ?string
    {
        return self::urlAlmacenamientoPublico($this->ruta_firma_director);
    }

    public static function urlAlmacenamientoPublico(?string $ruta): ?string
    {
        if (empty($ruta)) {
            return null;
        }

        if (str_starts_with($ruta, '/') || str_starts_with($ruta, 'http://') || str_starts_with($ruta, 'https://')) {
            return $ruta;
        }

        return '/storage/'.ltrim($ruta, '/');
    }
}

<?php

namespace App\Models;

use App\Enums\EstadoCurso;
use App\Enums\EstadoInscripcion;
use Database\Factories\CursoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $codigo
 * @property string|null $codigo_pdp
 * @property int $anio_pdp
 * @property string $categoria_pdp
 * @property string $modalidad
 * @property string $tipo_curso
 * @property float|string $presupuesto_asignado
 * @property float|string $presupuesto_ejecutado
 * @property string|null $enlace_reunion_virtual
 * @property string $titulo
 * @property string|null $institucion
 * @property string|null $descripcion
 * @property int|null $docente_id
 * @property string|null $nombre_docente
 * @property Carbon $fecha_inicio
 * @property Carbon $fecha_fin
 * @property int $horas
 * @property int $total_sesiones
 * @property int $porcentaje_asistencia_minima
 * @property int $capacidad
 * @property EstadoCurso|string $estado
 * @property Carbon|null $acta_cerrada_en
 * @property int|null $acta_cerrada_por
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read int|null $inscripciones_count
 * @property-read Usuario|null $docente
 * @property-read Usuario|null $cerradorActa
 * @property-read Collection<int, Inscripcion> $inscripciones
 * @property-read Collection<int, RegistroAsistencia> $registrosAsistencia
 * @property-read Collection<int, MaterialCurso> $materiales
 * @property-read Collection<int, AvisoCurso> $avisos
 * @property-read ConfiguracionCertificado|null $configuracionCertificado
 * @property-read string $nombre_docente_mostrar
 * @property-read int $vacantes_disponibles
 */
#[Fillable([
    'codigo',
    'codigo_pdp',
    'anio_pdp',
    'categoria_pdp',
    'modalidad',
    'tipo_curso',
    'presupuesto_asignado',
    'presupuesto_ejecutado',
    'enlace_reunion_virtual',
    'titulo',
    'institucion',
    'descripcion',
    'docente_id',
    'nombre_docente',
    'fecha_inicio',
    'fecha_fin',
    'horas',
    'total_sesiones',
    'porcentaje_asistencia_minima',
    'capacidad',
    'estado',
    'acta_cerrada_en',
    'acta_cerrada_por',
])]
class Curso extends Model
{
    /** @use HasFactory<CursoFactory> */
    use HasFactory;

    public const MINUTOS_MAXIMOS_BLOQUE_SESION = 240;

    protected $table = 'cursos';

    /**
     * @var list<string>
     */
    protected $appends = ['nombre_docente_mostrar'];

    protected static function newFactory(): CursoFactory
    {
        return CursoFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'anio_pdp' => 'integer',
            'presupuesto_asignado' => 'decimal:2',
            'presupuesto_ejecutado' => 'decimal:2',
            'fecha_inicio' => 'date:Y-m-d',
            'fecha_fin' => 'date:Y-m-d',
            'horas' => 'integer',
            'total_sesiones' => 'integer',
            'porcentaje_asistencia_minima' => 'integer',
            'capacidad' => 'integer',
            'estado' => EstadoCurso::class,
            'acta_cerrada_en' => 'datetime',
        ];
    }

    /**
     * Docente o instructor asignado al curso.
     *
     * @return BelongsTo<Usuario, $this>
     */
    public function docente(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'docente_id');
    }

    /**
     * Usuario que ejecutó el cierre oficial del acta.
     *
     * @return BelongsTo<Usuario, $this>
     */
    public function cerradorActa(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'acta_cerrada_por');
    }

    /**
     * Verifica si el acta oficial se encuentra cerrada.
     */
    public function actaEstaCerrada(): bool
    {
        return ! is_null($this->acta_cerrada_en);
    }

    /**
     * Obtiene el nombre completo del ponente o docente responsable para mostrar en vistas y diplomas.
     */
    public function getNombreDocenteMostrarAttribute(): string
    {
        if (! empty($this->nombre_docente)) {
            return $this->nombre_docente;
        }

        if ($this->relationLoaded('docente') && $this->docente) {
            return $this->docente->nombre_completo;
        }

        if ($this->docente_id && $this->docente) {
            return $this->docente->nombre_completo;
        }

        return 'Ponente / Docente por asignar';
    }

    /**
     * Genera el siguiente código institucional correlativo (ej. SIGC-2026-004).
     */
    public static function generarSiguienteCodigo(?string $anio = null): string
    {
        $anioResuelto = $anio ?? (string) now()->year;
        $prefijo = "SIGC-{$anioResuelto}-";
        $codigos = static::query()
            ->where('codigo', 'like', "{$prefijo}%")
            ->pluck('codigo');

        $maxNumero = 0;
        $patron = '/^'.preg_quote($prefijo, '/').'(\d+)$/';

        foreach ($codigos as $codigo) {
            if (preg_match($patron, (string) $codigo, $coincidencias) === 1) {
                $numero = (int) $coincidencias[1];
                if ($numero > $maxNumero) {
                    $maxNumero = $numero;
                }
            }
        }

        $siguienteNumero = $maxNumero + 1;

        return $prefijo.str_pad((string) $siguienteNumero, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Inscripciones registradas en el curso.
     *
     * @return HasMany<Inscripcion, $this>
     */
    public function inscripciones(): HasMany
    {
        return $this->hasMany(Inscripcion::class, 'curso_id');
    }

    /**
     * Registros de asistencia consolidada por sesión.
     *
     * @return HasMany<RegistroAsistencia, $this>
     */
    public function registrosAsistencia(): HasMany
    {
        return $this->hasMany(RegistroAsistencia::class, 'curso_id');
    }

    /**
     * Materiales didácticos y grabaciones del curso.
     *
     * @return HasMany<MaterialCurso, $this>
     */
    public function materiales(): HasMany
    {
        return $this->hasMany(MaterialCurso::class, 'curso_id');
    }

    /**
     * Avisos y recordatorios enviados a los participantes del curso.
     *
     * @return HasMany<AvisoCurso, $this>
     */
    public function avisos(): HasMany
    {
        return $this->hasMany(AvisoCurso::class, 'curso_id');
    }

    /**
     * Configuración visual independiente de los certificados del curso.
     *
     * @return HasOne<ConfiguracionCertificado, $this>
     */
    public function configuracionCertificado(): HasOne
    {
        return $this->hasOne(ConfiguracionCertificado::class, 'curso_id');
    }

    /**
     * Duración esperada por sesión en minutos, acotada al tope máximo por bloque institucional.
     */
    public function minutosProgramadosPorSesion(): int
    {
        $totalSesiones = max(1, (int) ($this->total_sesiones ?: 4));
        $horas = max(0, (int) $this->horas);

        return min(
            self::MINUTOS_MAXIMOS_BLOQUE_SESION,
            max(1, (int) round(($horas * 60) / $totalSesiones)),
        );
    }

    /**
     * Cantidad de vacantes restantes disponibles.
     */
    public function getVacantesDisponiblesAttribute(): int
    {
        $inscritos = $this->inscripciones_count !== null
            ? (int) $this->inscripciones_count
            : $this->inscripciones()->where('estado', '!=', EstadoInscripcion::Cancelado->value)->count();

        return max(0, $this->capacidad - $inscritos);
    }

    /**
     * Determina si el curso aún cuenta con cupos disponibles.
     */
    public function tieneVacantesDisponibles(): bool
    {
        return $this->vacantes_disponibles > 0;
    }

    /**
     * Filtra cursos por palabra clave de búsqueda y estado.
     *
     * @param  Builder<Curso>  $consulta
     * @param  array{busqueda?: ?string, estado?: ?string}  $filtros
     */
    public function scopeFiltrar(Builder $consulta, array $filtros): void
    {
        $consulta->when($filtros['busqueda'] ?? null, function (Builder $consultaInterna, string $busqueda): void {
            $consultaInterna->where(function (Builder $subconsulta) use ($busqueda): void {
                $subconsulta->where('titulo', 'like', "%{$busqueda}%")
                    ->orWhere('codigo', 'like', "%{$busqueda}%")
                    ->orWhere('descripcion', 'like', "%{$busqueda}%");
            });
        })->when($filtros['estado'] ?? null, function (Builder $consultaInterna, string $estado): void {
            if ($estado !== 'todos' && $estado !== 'all') {
                $consultaInterna->where('estado', $estado);
            }
        });
    }
}

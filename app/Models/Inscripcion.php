<?php

namespace App\Models;

use App\Enums\EstadoInscripcion;
use App\Services\ServicioEvaluacionAcademica;
use Database\Factories\InscripcionFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $curso_id
 * @property int|null $usuario_id
 * @property string|null $codigo_credencial
 * @property string $dni
 * @property string $nombres
 * @property string $paterno
 * @property string|null $materno
 * @property string $correo
 * @property string|null $telefono
 * @property string|null $unidad_organica
 * @property string|null $cargo
 * @property string|null $regimen_laboral
 * @property string $estado
 * @property int $sesiones_asistidas
 * @property string|float|null $nota_final
 * @property string|null $codigo_certificado
 * @property string|null $hash_certificado
 * @property Carbon|null $certificado_emitido_en
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Curso $curso
 * @property-read Usuario|null $usuario
 * @property-read Collection<int, RegistroAsistencia> $registrosAsistencia
 * @property-read Collection<int, MarcaAsistencia> $marcasAsistencia
 * @property-read string $nombre_completo
 * @property-read float $porcentaje_asistencia
 */
class Inscripcion extends Model
{
    /** @use HasFactory<InscripcionFactory> */
    use HasFactory;

    protected $table = 'inscripciones';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'curso_id',
        'usuario_id',
        'codigo_credencial',
        'dni',
        'nombres',
        'paterno',
        'materno',
        'correo',
        'telefono',
        'unidad_organica',
        'cargo',
        'regimen_laboral',
        'estado',
        'sesiones_asistidas',
        'nota_final',
        'codigo_certificado',
        'hash_certificado',
        'certificado_emitido_en',
    ];

    /**
     * @var list<string>
     */
    protected $appends = ['nombre_completo', 'porcentaje_asistencia'];

    protected static function newFactory(): InscripcionFactory
    {
        return InscripcionFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sesiones_asistidas' => 'integer',
            'nota_final' => 'decimal:2',
            'certificado_emitido_en' => 'datetime',
        ];
    }

    public static function generarCodigoCredencial(int $cursoId, ?string $dni = null): string
    {
        $sufijo = ($dni !== null && trim($dni) !== '')
            ? trim($dni)
            : strtoupper(substr(md5(uniqid('', true)), 0, 8));

        return "INS-{$cursoId}-{$sufijo}";
    }

    protected static function booted(): void
    {
        static::creating(function (Inscripcion $inscripcion): void {
            if (empty($inscripcion->codigo_credencial)) {
                $inscripcion->codigo_credencial = self::generarCodigoCredencial(
                    (int) $inscripcion->curso_id,
                    $inscripcion->dni,
                );
            }
        });
    }

    public function getCodigoCredencialAttribute(?string $valor): string
    {
        if (! empty($valor)) {
            return $valor;
        }

        $sufijo = $this->dni ?: '00000000';

        return "INS-{$this->curso_id}-{$sufijo}";
    }

    /**
     * Curso al que corresponde la inscripción.
     *
     * @return BelongsTo<Curso, $this>
     */
    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class, 'curso_id');
    }

    /**
     * Usuario vinculado en el sistema.
     *
     * @return BelongsTo<Usuario, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    /**
     * Historial de asistencias consolidadas por sesión.
     *
     * @return HasMany<RegistroAsistencia, $this>
     */
    public function registrosAsistencia(): HasMany
    {
        return $this->hasMany(RegistroAsistencia::class, 'inscripcion_id');
    }

    /**
     * Marcas de ingreso y salida registradas en el kiosco.
     *
     * @return HasMany<MarcaAsistencia, $this>
     */
    public function marcasAsistencia(): HasMany
    {
        return $this->hasMany(MarcaAsistencia::class, 'inscripcion_id');
    }

    /**
     * Nombre completo del participante inscrito.
     */
    public function getNombreCompletoAttribute(): string
    {
        return trim("{$this->nombres} {$this->paterno} {$this->materno}");
    }

    /**
     * Devuelve el estado tipado de la inscripción.
     */
    public function estadoEnum(): EstadoInscripcion
    {
        return EstadoInscripcion::tryFrom($this->estado) ?? EstadoInscripcion::Inscrito;
    }

    /**
     * Determina si la inscripción fue aprobada oficialmente.
     */
    public function estaAprobado(): bool
    {
        return $this->estado === EstadoInscripcion::Aprobado->value;
    }

    /**
     * Determina si la inscripción fue cancelada.
     */
    public function estaCancelado(): bool
    {
        return $this->estado === EstadoInscripcion::Cancelado->value;
    }

    /**
     * Porcentaje de asistencia calculado respecto al total de sesiones del curso.
     */
    public function getPorcentajeAsistenciaAttribute(): float
    {
        $curso = $this->relationLoaded('curso')
            ? $this->getRelation('curso')
            : $this->curso()->select(['id', 'total_sesiones', 'porcentaje_asistencia_minima'])->first();

        if (! $curso instanceof Curso) {
            return (new ServicioEvaluacionAcademica)->calcularPorcentajeAsistencia(
                $this->sesiones_asistidas,
                new Curso(['total_sesiones' => 4]),
            );
        }

        return (new ServicioEvaluacionAcademica)->calcularPorcentajeAsistencia($this->sesiones_asistidas, $curso);
    }

    /**
     * Determina si el participante cumple los requisitos de nota y asistencia.
     */
    public function cumpleCriteriosAprobacion(): bool
    {
        $nota = ! is_null($this->nota_final) ? (float) $this->nota_final : null;

        return (new ServicioEvaluacionAcademica)->cumpleCriteriosAprobacion(
            $this->curso,
            $this->porcentaje_asistencia,
            $nota,
        );
    }
}

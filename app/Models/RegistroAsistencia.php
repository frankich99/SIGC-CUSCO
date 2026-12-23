<?php

namespace App\Models;

use Database\Factories\RegistroAsistenciaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $curso_id
 * @property int $inscripcion_id
 * @property int $numero_sesion
 * @property string $estado
 * @property string $metodo
 * @property int|null $minutos_presente
 * @property Carbon|null $hora_entrada
 * @property Carbon|null $hora_salida
 * @property int $minutos_asistidos
 * @property Carbon|null $registrado_en
 * @property int|null $registrado_por
 * @property string|null $justificacion
 * @property int|null $justificado_por
 * @property Carbon|null $justificado_en
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Curso $curso
 * @property-read Inscripcion $inscripcion
 * @property-read Usuario|null $registrador
 * @property-read Usuario|null $justificador
 */
class RegistroAsistencia extends Model
{
    /** @use HasFactory<RegistroAsistenciaFactory> */
    use HasFactory;

    /**
     * Estados que suman asistencia válida para el porcentaje del curso.
     *
     * @var list<string>
     */
    public const ESTADOS_CONTABILIZADOS = ['presente', 'tardanza'];

    /**
     * Todos los estados válidos de asistencia por sesión.
     *
     * @var list<string>
     */
    public const ESTADOS = ['presente', 'tardanza', 'falta', 'parcial', 'sin_salida'];

    protected $table = 'registros_asistencia';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'curso_id',
        'inscripcion_id',
        'numero_sesion',
        'estado',
        'metodo',
        'minutos_presente',
        'hora_entrada',
        'hora_salida',
        'minutos_asistidos',
        'registrado_en',
        'registrado_por',
        'justificacion',
        'justificado_por',
        'justificado_en',
    ];

    protected static function newFactory(): RegistroAsistenciaFactory
    {
        return RegistroAsistenciaFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'numero_sesion' => 'integer',
            'minutos_presente' => 'integer',
            'hora_entrada' => 'datetime',
            'hora_salida' => 'datetime',
            'minutos_asistidos' => 'integer',
            'registrado_en' => 'datetime',
            'justificado_en' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Curso, $this>
     */
    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class, 'curso_id');
    }

    /**
     * @return BelongsTo<Inscripcion, $this>
     */
    public function inscripcion(): BelongsTo
    {
        return $this->belongsTo(Inscripcion::class, 'inscripcion_id');
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function registrador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'registrado_por');
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function justificador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'justificado_por');
    }
}

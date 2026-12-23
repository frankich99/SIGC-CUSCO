<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $curso_id
 * @property int $inscripcion_id
 * @property int $numero_sesion
 * @property string $tipo
 * @property string $origen
 * @property Carbon $marcado_en
 * @property string|null $uuid_cliente
 * @property int|null $registrado_por
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Curso $curso
 * @property-read Inscripcion $inscripcion
 * @property-read Usuario|null $registrador
 */
class MarcaAsistencia extends Model
{
    public const TIPO_ENTRADA = 'entrada';

    public const TIPO_SALIDA = 'salida';

    public const ORIGEN_LECTOR_DNI = 'dni_lector';

    public const ORIGEN_QR = 'qr';

    public const ORIGEN_MANUAL = 'manual';

    protected $table = 'marcas_asistencia';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'curso_id',
        'inscripcion_id',
        'numero_sesion',
        'tipo',
        'origen',
        'marcado_en',
        'uuid_cliente',
        'registrado_por',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'numero_sesion' => 'integer',
            'marcado_en' => 'datetime',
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
}

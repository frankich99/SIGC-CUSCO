<?php

namespace App\Models;

use Database\Factories\SolicitudRolFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $usuario_id
 * @property string $rol_actual
 * @property string $rol_solicitado
 * @property string $motivo
 * @property string|null $referencia
 * @property string $estado
 * @property int|null $revisado_por
 * @property string|null $observacion_revision
 * @property Carbon|null $revisado_en
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Usuario $usuario
 * @property-read Usuario|null $revisor
 */
#[Fillable([
    'usuario_id',
    'rol_actual',
    'rol_solicitado',
    'motivo',
    'referencia',
    'estado',
    'revisado_por',
    'observacion_revision',
    'revisado_en',
])]
class SolicitudRol extends Model
{
    /** @use HasFactory<SolicitudRolFactory> */
    use HasFactory;

    public const string ESTADO_PENDIENTE = 'pendiente';

    public const string ESTADO_APROBADA = 'aprobada';

    public const string ESTADO_RECHAZADA = 'rechazada';

    protected $table = 'solicitudes_rol';

    protected static function newFactory(): SolicitudRolFactory
    {
        return SolicitudRolFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'revisado_en' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function revisor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'revisado_por');
    }

    public function estaPendiente(): bool
    {
        return $this->estado === self::ESTADO_PENDIENTE;
    }
}

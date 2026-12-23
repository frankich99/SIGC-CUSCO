<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $curso_id
 * @property int $numero_sesion
 * @property string $dni
 * @property string $tipo
 * @property string $motivo
 * @property Carbon $escaneado_en
 * @property string|null $uuid_cliente
 * @property int|null $registrado_por
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Curso $curso
 * @property-read Usuario|null $registrador
 */
class EscaneoNoInscrito extends Model
{
    protected $table = 'escaneos_no_inscritos';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'curso_id',
        'numero_sesion',
        'dni',
        'tipo',
        'motivo',
        'escaneado_en',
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
            'escaneado_en' => 'datetime',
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
     * @return BelongsTo<Usuario, $this>
     */
    public function registrador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'registrado_por');
    }
}

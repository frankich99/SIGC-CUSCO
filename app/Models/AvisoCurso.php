<?php

namespace App\Models;

use Database\Factories\AvisoCursoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $curso_id
 * @property int|null $enviado_por
 * @property string $tipo
 * @property string $titulo
 * @property string $mensaje
 * @property int $cantidad_destinatarios
 * @property Carbon $enviado_en
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Curso $curso
 * @property-read Usuario|null $emisor
 */
class AvisoCurso extends Model
{
    /** @use HasFactory<AvisoCursoFactory> */
    use HasFactory;

    public const TIPO_RECORDATORIO = 'recordatorio';

    public const TIPO_HORARIO = 'horario';

    public const TIPO_MODIFICACION = 'modificacion';

    public const TIPO_AVISO = 'aviso';

    protected $table = 'avisos_curso';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'curso_id',
        'enviado_por',
        'tipo',
        'titulo',
        'mensaje',
        'cantidad_destinatarios',
        'enviado_en',
    ];

    protected static function newFactory(): AvisoCursoFactory
    {
        return AvisoCursoFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cantidad_destinatarios' => 'integer',
            'enviado_en' => 'datetime',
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
    public function emisor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'enviado_por');
    }
}

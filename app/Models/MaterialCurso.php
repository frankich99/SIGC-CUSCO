<?php

namespace App\Models;

use Database\Factories\MaterialCursoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $curso_id
 * @property string $titulo
 * @property string $tipo
 * @property string $enlace
 * @property string|null $descripcion
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Curso $curso
 */
class MaterialCurso extends Model
{
    /** @use HasFactory<MaterialCursoFactory> */
    use HasFactory;

    protected $table = 'materiales_curso';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'curso_id',
        'titulo',
        'tipo',
        'enlace',
        'descripcion',
    ];

    protected static function newFactory(): MaterialCursoFactory
    {
        return MaterialCursoFactory::new();
    }

    /**
     * @return BelongsTo<Curso, $this>
     */
    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class, 'curso_id');
    }
}

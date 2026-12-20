<?php

namespace Database\Factories;

use App\Models\AvisoCurso;
use App\Models\Curso;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AvisoCurso>
 */
class AvisoCursoFactory extends Factory
{
    protected $model = AvisoCurso::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'curso_id' => Curso::factory(),
            'enviado_por' => Usuario::factory()->docente(),
            'tipo' => AvisoCurso::TIPO_RECORDATORIO,
            'titulo' => 'Recordatorio de sesión programada',
            'mensaje' => fake()->paragraph(),
            'cantidad_destinatarios' => 5,
            'enviado_en' => now(),
        ];
    }
}

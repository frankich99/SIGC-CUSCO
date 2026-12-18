<?php

namespace Database\Factories;

use App\Models\Curso;
use App\Models\MaterialCurso;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaterialCurso>
 */
class MaterialCursoFactory extends Factory
{
    protected $model = MaterialCurso::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'curso_id' => Curso::factory(),
            'titulo' => 'Material didáctico de sesión',
            'tipo' => 'documento',
            'enlace' => 'https://unsaac.edu.pe/recurso.pdf',
            'descripcion' => fake()->sentence(),
        ];
    }
}

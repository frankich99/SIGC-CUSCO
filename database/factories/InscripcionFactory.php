<?php

namespace Database\Factories;

use App\Enums\EstadoInscripcion;
use App\Models\Curso;
use App\Models\Inscripcion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Inscripcion>
 */
class InscripcionFactory extends Factory
{
    protected $model = Inscripcion::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'curso_id' => Curso::factory(),
            'usuario_id' => null,
            'dni' => fake()->unique()->numerify('########'),
            'nombres' => mb_strtoupper(fake()->firstName()),
            'paterno' => mb_strtoupper(fake()->lastName()),
            'materno' => mb_strtoupper(fake()->lastName()),
            'correo' => fake()->unique()->safeEmail(),
            'telefono' => '9'.fake()->numerify('########'),
            'estado' => EstadoInscripcion::Inscrito->value,
            'sesiones_asistidas' => 0,
            'nota_final' => null,
        ];
    }
}

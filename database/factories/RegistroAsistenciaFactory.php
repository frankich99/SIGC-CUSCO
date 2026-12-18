<?php

namespace Database\Factories;

use App\Models\Curso;
use App\Models\Inscripcion;
use App\Models\RegistroAsistencia;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RegistroAsistencia>
 */
class RegistroAsistenciaFactory extends Factory
{
    protected $model = RegistroAsistencia::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'curso_id' => Curso::factory(),
            'inscripcion_id' => Inscripcion::factory(),
            'numero_sesion' => 1,
            'estado' => 'presente',
            'metodo' => 'manual',
            'registrado_en' => now(),
        ];
    }
}

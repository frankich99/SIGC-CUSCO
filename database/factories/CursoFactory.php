<?php

namespace Database\Factories;

use App\Enums\EstadoCurso;
use App\Models\Curso;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Curso>
 */
class CursoFactory extends Factory
{
    protected $model = Curso::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $fechaInicio = fake()->dateTimeBetween('+1 week', '+1 month');
        $fechaFin = (clone $fechaInicio)->modify('+2 weeks');

        return [
            'codigo' => 'SIGC-'.fake()->unique()->numerify('2026-###'),
            'titulo' => fake()->randomElement([
                'Desarrollo de Aplicaciones Web con Laravel 13',
                'Arquitectura de Software y Patrones de Diseño',
                'Seguridad Informática y Ethical Hacking',
                'Inteligencia Artificial Aplicada a la Industria',
                'Gestión Ágil de Proyectos con Scrum y Kanban',
            ]),
            'institucion' => 'Municipalidad Distrital de San Jerónimo',
            'descripcion' => fake()->paragraph(),
            'docente_id' => Usuario::factory()->docente(),
            'nombre_docente' => fake()->name(),
            'modalidad' => 'presencial',
            'tipo_curso' => 'interno',
            'fecha_inicio' => $fechaInicio->format('Y-m-d'),
            'fecha_fin' => $fechaFin->format('Y-m-d'),
            'horas' => fake()->randomElement([20, 30, 40, 60]),
            'total_sesiones' => 4,
            'porcentaje_asistencia_minima' => 75,
            'capacidad' => fake()->numberBetween(15, 50),
            'presupuesto_asignado' => 2000.00,
            'presupuesto_ejecutado' => 1500.00,
            'estado' => EstadoCurso::Abierto,
        ];
    }
}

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
            'codigo' => 'SIGC-2026-'.fake()->unique()->numerify('#####'),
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
            'nombre_docente' => function (array $atributos): string {
                if ($atributos['docente_id'] instanceof Usuario) {
                    return $atributos['docente_id']->nombre_completo;
                }

                if (is_numeric($atributos['docente_id'])) {
                    $docente = Usuario::query()->find((int) $atributos['docente_id']);

                    return $docente instanceof Usuario ? $docente->nombre_completo : fake()->name();
                }

                return fake()->name();
            },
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

    public function enCurso(): static
    {
        return $this->state(fn (): array => [
            'estado' => EstadoCurso::EnCurso,
        ]);
    }

    public function concluido(): static
    {
        return $this->state(fn (): array => [
            'estado' => EstadoCurso::Concluido,
        ]);
    }

    public function cancelado(): static
    {
        return $this->state(fn (): array => [
            'estado' => EstadoCurso::Cancelado,
        ]);
    }

    public function virtual(?string $enlace = 'https://meet.google.com/sigc-demo-test'): static
    {
        return $this->state(fn (): array => [
            'modalidad' => 'virtual',
            'enlace_reunion_virtual' => $enlace,
        ]);
    }

    public function hibrido(?string $enlace = 'https://meet.google.com/sigc-hibrido-test'): static
    {
        return $this->state(fn (): array => [
            'modalidad' => 'hibrido',
            'enlace_reunion_virtual' => $enlace,
        ]);
    }

    public function actaCerrada(?Usuario $cerradoPor = null): static
    {
        return $this->state(fn (): array => [
            'estado' => EstadoCurso::Concluido,
            'acta_cerrada_en' => now(),
            'acta_cerrada_por' => $cerradoPor instanceof Usuario ? $cerradoPor->id : Usuario::factory()->administrador(),
        ]);
    }
}

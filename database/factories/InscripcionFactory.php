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
            'codigo_credencial' => static function (array $atributos): string {
                $cursoId = $atributos['curso_id'] ?? 0;
                $dni = $atributos['dni'] ?? null;

                return Inscripcion::generarCodigoCredencial(
                    is_numeric($cursoId) ? (int) $cursoId : 0,
                    is_string($dni) ? $dni : null,
                );
            },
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

    public function enCurso(int $sesiones = 1): static
    {
        return $this->state(fn (): array => [
            'estado' => EstadoInscripcion::EnCurso->value,
            'sesiones_asistidas' => $sesiones,
        ]);
    }

    public function aprobado(float $nota = 16.0, int $sesiones = 4): static
    {
        return $this->state(fn (): array => [
            'estado' => EstadoInscripcion::Aprobado->value,
            'nota_final' => $nota,
            'sesiones_asistidas' => $sesiones,
        ]);
    }

    public function reprobado(float $nota = 9.0, int $sesiones = 1): static
    {
        return $this->state(fn (): array => [
            'estado' => EstadoInscripcion::Reprobado->value,
            'nota_final' => $nota,
            'sesiones_asistidas' => $sesiones,
        ]);
    }

    public function cancelado(): static
    {
        return $this->state(fn (): array => [
            'estado' => EstadoInscripcion::Cancelado->value,
        ]);
    }
}

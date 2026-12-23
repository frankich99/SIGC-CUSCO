<?php

namespace Database\Factories;

use App\Enums\EstadoAsistencia;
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
            'inscripcion_id' => static function (array $atributos): int {
                $cursoId = $atributos['curso_id'] ?? null;

                return Inscripcion::factory()
                    ->create(is_numeric($cursoId) ? ['curso_id' => (int) $cursoId] : [])
                    ->id;
            },
            'curso_id' => static fn (array $atributos): int => (int) Inscripcion::query()
                ->whereKey($atributos['inscripcion_id'])
                ->value('curso_id'),
            'numero_sesion' => 1,
            'estado' => EstadoAsistencia::Presente->value,
            'metodo' => 'manual',
            'hora_entrada' => now(),
            'minutos_asistidos' => 120,
            'minutos_presente' => 120,
            'registrado_en' => now(),
        ];
    }

    public function tardanza(): static
    {
        return $this->state(fn (): array => [
            'estado' => EstadoAsistencia::Tardanza->value,
        ]);
    }

    public function falta(): static
    {
        return $this->state(fn (): array => [
            'estado' => EstadoAsistencia::Falta->value,
            'hora_entrada' => null,
            'minutos_asistidos' => 0,
            'minutos_presente' => null,
        ]);
    }

    public function parcial(int $minutos = 60): static
    {
        return $this->state(fn (): array => [
            'estado' => EstadoAsistencia::Parcial->value,
            'minutos_asistidos' => $minutos,
            'minutos_presente' => $minutos,
        ]);
    }

    public function sinSalida(): static
    {
        return $this->state(fn (): array => [
            'estado' => EstadoAsistencia::SinSalida->value,
            'hora_salida' => null,
            'minutos_asistidos' => 0,
            'minutos_presente' => 0,
        ]);
    }

    public function porQr(): static
    {
        return $this->state(fn (): array => [
            'metodo' => 'qr_proyeccion',
        ]);
    }

    public function porLectorDni(): static
    {
        return $this->state(fn (): array => [
            'metodo' => 'dni_lector',
        ]);
    }
}

<?php

namespace Database\Factories;

use App\Enums\RolUsuario;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<Usuario>
 */
class UsuarioFactory extends Factory
{
    protected $model = Usuario::class;

    protected static ?string $contrasena = null;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'dni' => fake()->unique()->numerify('########'),
            'name' => fake()->firstName(),
            'paterno' => fake()->lastName(),
            'materno' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'rol' => RolUsuario::Participante,
            'email_verified_at' => now(),
            'password' => static::$contrasena ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function sinVerificar(): static
    {
        return $this->state(fn (array $atributos): array => [
            'email_verified_at' => null,
        ]);
    }

    public function administrador(): static
    {
        return $this->state(fn (array $atributos): array => [
            'rol' => RolUsuario::Admin,
        ]);
    }

    public function docente(): static
    {
        return $this->state(fn (array $atributos): array => [
            'rol' => RolUsuario::Docente,
        ]);
    }
}

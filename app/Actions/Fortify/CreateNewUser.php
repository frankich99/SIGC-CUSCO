<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\Usuario;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * @param  array<string, string|null>  $input
     */
    public function create(array $input): Usuario
    {
        if (array_key_exists('dni', $input)) {
            $dniLimpio = trim((string) $input['dni']);
            $input['dni'] = $dniLimpio !== '' ? $dniLimpio : null;
        }

        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ], [
            'dni.regex' => 'El DNI debe contener exactamente 8 dígitos numéricos.',
            'dni.unique' => 'Este DNI ya se encuentra registrado en el sistema.',
        ])->validate();

        $usuario = Usuario::create([
            'name' => (string) $input['name'],
            'paterno' => $input['paterno'] ?? null,
            'materno' => $input['materno'] ?? null,
            'email' => (string) $input['email'],
            'dni' => $input['dni'] ?? null,
            'password' => (string) $input['password'],
        ]);

        $usuario->vincularInscripcionesPorDni();

        return $usuario;
    }
}

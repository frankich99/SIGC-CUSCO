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
     * @param  array<string, mixed>  $input
     */
    public function create(array $input): Usuario
    {
        foreach (['dni', 'paterno', 'materno'] as $campoOpcional) {
            if (array_key_exists($campoOpcional, $input) && is_string($input[$campoOpcional])) {
                $valorLimpio = trim($input[$campoOpcional]);
                $input[$campoOpcional] = $valorLimpio !== '' ? $valorLimpio : null;
            }
        }

        if (isset($input['email']) && is_string($input['email'])) {
            $input['email'] = mb_strtolower(trim($input['email']));
        }

        Validator::make($input, [
            ...$this->profileRules(),
            'paterno' => ['nullable', 'string', 'max:100'],
            'materno' => ['nullable', 'string', 'max:100'],
            'password' => $this->passwordRules(),
        ], [
            'dni.regex' => 'El DNI debe contener exactamente 8 dígitos numéricos.',
            'dni.unique' => 'Este DNI ya se encuentra registrado en el sistema.',
        ])->validate();

        $usuario = Usuario::create([
            'name' => trim((string) $input['name']),
            'paterno' => isset($input['paterno']) && is_string($input['paterno']) ? $input['paterno'] : null,
            'materno' => isset($input['materno']) && is_string($input['materno']) ? $input['materno'] : null,
            'email' => (string) $input['email'],
            'dni' => isset($input['dni']) && is_string($input['dni']) ? $input['dni'] : null,
            'password' => (string) $input['password'],
        ]);

        // No se vinculan inscripciones aquí: el correo aún no está verificado (CWE-639 / hijacking).
        return $usuario;
    }
}

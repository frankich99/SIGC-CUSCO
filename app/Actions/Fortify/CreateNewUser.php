<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string|null>  $input
     */
    public function create(array $input): User
    {
        if (array_key_exists('dni', $input)) {
            $cleanDni = trim((string) $input['dni']);
            $input['dni'] = $cleanDni !== '' ? $cleanDni : null;
        }

        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ], [
            'dni.regex' => 'El DNI debe contener exactamente 8 dígitos numéricos.',
            'dni.unique' => 'Este DNI ya se encuentra registrado en el sistema.',
        ])->validate();

        $user = User::create([
            'name' => (string) $input['name'],
            'email' => (string) $input['email'],
            'dni' => $input['dni'] ?? null,
            'password' => (string) $input['password'],
        ]);

        $user->linkEnrollmentsByDni();

        return $user;
    }
}

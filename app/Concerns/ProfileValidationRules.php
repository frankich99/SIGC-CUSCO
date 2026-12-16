<?php

namespace App\Concerns;

use App\Models\Usuario;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

trait ProfileValidationRules
{
    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    protected function profileRules(?int $usuarioId = null): array
    {
        return [
            'name' => $this->nameRules(),
            'email' => $this->emailRules($usuarioId),
            'dni' => $this->dniRules($usuarioId),
        ];
    }

    /**
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function dniRules(?int $usuarioId = null): array
    {
        return [
            'nullable',
            'string',
            'regex:/^\d{8}$/',
            $usuarioId === null
                ? Rule::unique(Usuario::class, 'dni')
                : Rule::unique(Usuario::class, 'dni')->ignore($usuarioId),
        ];
    }

    /**
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function nameRules(): array
    {
        return ['required', 'string', 'max:255'];
    }

    /**
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function emailRules(?int $usuarioId = null): array
    {
        return [
            'required',
            'string',
            'email',
            'max:255',
            $usuarioId === null
                ? Rule::unique(Usuario::class)
                : Rule::unique(Usuario::class)->ignore($usuarioId),
        ];
    }
}

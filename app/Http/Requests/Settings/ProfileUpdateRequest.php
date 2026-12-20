<?php

namespace App\Http\Requests\Settings;

use App\Concerns\ProfileValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ProfileUpdateRequest extends FormRequest
{
    use ProfileValidationRules;

    /**
     * Prepare input values before validating.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('dni') && is_string($this->input('dni'))) {
            $cleanDni = trim($this->input('dni'));
            $this->merge([
                'dni' => $cleanDni !== '' ? $cleanDni : null,
            ]);
        }

        if ($this->has('email') && is_string($this->input('email'))) {
            $this->merge([
                'email' => mb_strtolower(trim($this->input('email'))),
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->profileRules($this->user()->id);
    }

    /**
     * Mensajes de validación en español para perfil.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'dni.regex' => 'El DNI debe contener exactamente 8 dígitos numéricos.',
            'dni.unique' => 'Este DNI ya está vinculado a otra cuenta en el sistema.',
        ];
    }
}

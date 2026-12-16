<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class GuardarInscripcionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'dni' => ['required', 'string', 'size:8', 'regex:/^[0-9]{8}$/'],
            'nombres' => ['required', 'string', 'max:150'],
            'paterno' => ['required', 'string', 'max:100'],
            'materno' => ['nullable', 'string', 'max:100'],
            'correo' => ['required', 'email', 'max:255'],
            'telefono' => ['nullable', 'string', 'regex:/^9[0-9]{8}$/'],
            'unidad_organica' => ['nullable', 'string', 'max:100'],
            'cargo' => ['nullable', 'string', 'max:120'],
            'regimen_laboral' => ['nullable', 'string', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'dni.required' => 'El número de DNI es obligatorio.',
            'dni.size' => 'El DNI debe contener exactamente 8 dígitos.',
            'dni.regex' => 'El DNI solo debe contener caracteres numéricos.',
            'nombres.required' => 'Los nombres del participante son obligatorios.',
            'paterno.required' => 'El apellido paterno del participante es obligatorio.',
            'correo.required' => 'El correo electrónico es obligatorio.',
            'correo.email' => 'El correo electrónico ingresado no tiene un formato válido.',
            'telefono.regex' => 'El número de celular debe contener exactamente 9 dígitos e iniciar con 9.',
        ];
    }
}

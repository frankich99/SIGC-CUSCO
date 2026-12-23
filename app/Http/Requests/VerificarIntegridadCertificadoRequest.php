<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class VerificarIntegridadCertificadoRequest extends FormRequest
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
            'codigo_certificado' => ['required', 'string', 'max:100'],
            'hash_certificado' => ['nullable', 'string', 'size:64', 'regex:/^[0-9a-fA-F]{64}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'codigo_certificado.required' => 'Debe ingresar o proporcionar el código del certificado.',
            'hash_certificado.size' => 'La huella criptográfica debe tener exactamente 64 caracteres hexadecimales.',
            'hash_certificado.regex' => 'La huella criptográfica debe contener únicamente caracteres hexadecimales.',
        ];
    }
}

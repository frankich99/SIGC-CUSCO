<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class VerifyCertificateIntegrityRequest extends FormRequest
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
            'certificate_code' => ['required', 'string', 'max:100'],
            'certificate_hash' => ['nullable', 'string', 'size:64'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'certificate_code.required' => 'Debe ingresar o proporcionar el código del certificado.',
            'certificate_hash.size' => 'La huella criptográfica debe tener exactamente 64 caracteres hexadecimales.',
        ];
    }
}

<?php

namespace App\Http\Requests\Asistencia;

use App\Models\Curso;
use App\Models\MarcaAsistencia;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class GuardarMarcaKioscoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $curso = $this->route('curso');

        return $curso instanceof Curso && Gate::allows('gestionarAsistencia', $curso);
    }

    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'identificador' => ['required', 'string', 'max:50'],
            'tipo' => ['required', Rule::in([MarcaAsistencia::TIPO_ENTRADA, MarcaAsistencia::TIPO_SALIDA])],
            'origen' => ['nullable', Rule::in([MarcaAsistencia::ORIGEN_LECTOR_DNI, MarcaAsistencia::ORIGEN_MANUAL])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'identificador.required' => 'Escanee o digite el DNI del participante.',
        ];
    }
}

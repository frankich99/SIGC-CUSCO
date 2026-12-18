<?php

namespace App\Http\Requests\Asistencia;

use App\Enums\EstadoAsistencia;
use App\Models\Curso;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class RegistrarAsistenciaSesionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $curso = $this->route('curso');

        return $curso instanceof Curso && Gate::allows('gestionarAcademico', $curso);
    }

    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'identificador' => ['required', 'string', 'max:50'],
            'estado' => [
                'nullable',
                'string',
                Rule::in([
                    EstadoAsistencia::Presente->value,
                    EstadoAsistencia::Tardanza->value,
                    EstadoAsistencia::Falta->value,
                ]),
            ],
            'metodo' => ['nullable', 'string', 'in:qr_proyeccion,manual,offline_sync'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'identificador.required' => 'Debe ingresar el DNI o código de credencial del participante.',
        ];
    }
}

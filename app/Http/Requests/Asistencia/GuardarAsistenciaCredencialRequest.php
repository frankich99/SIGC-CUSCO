<?php

namespace App\Http\Requests\Asistencia;

use App\Enums\EstadoAsistencia;
use App\Models\Curso;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class GuardarAsistenciaCredencialRequest extends FormRequest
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
        $totalSesiones = $this->totalSesiones();

        return [
            'codigo' => ['required', 'string', 'max:50'],
            'numero_sesion' => ['required', 'integer', 'min:1', 'max:'.$totalSesiones],
            'estado' => [
                'nullable',
                'string',
                Rule::in([
                    EstadoAsistencia::Presente->value,
                    EstadoAsistencia::Tardanza->value,
                    EstadoAsistencia::Falta->value,
                ]),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $totalSesiones = $this->totalSesiones();

        return [
            'codigo.required' => 'El código de credencial o DNI es obligatorio.',
            'numero_sesion.required' => 'Debe especificar el número de sesión.',
            'numero_sesion.min' => 'El número de sesión debe ser al menos 1.',
            'numero_sesion.max' => "El número de sesión no puede ser mayor a {$totalSesiones}.",
        ];
    }

    private function totalSesiones(): int
    {
        $curso = $this->route('curso');

        return $curso instanceof Curso ? max(1, (int) ($curso->total_sesiones ?: 4)) : 4;
    }
}

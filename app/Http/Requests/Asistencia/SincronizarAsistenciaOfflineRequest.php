<?php

namespace App\Http\Requests\Asistencia;

use App\Enums\EstadoAsistencia;
use App\Models\Curso;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SincronizarAsistenciaOfflineRequest extends FormRequest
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
        $curso = $this->route('curso');
        $totalSesiones = $curso instanceof Curso ? max(1, (int) ($curso->total_sesiones ?: 4)) : 4;

        return [
            'elementos' => ['required', 'array', 'max:500'],
            'elementos.*.identificador' => ['required', 'string', 'max:50'],
            'elementos.*.numero_sesion' => ['required', 'integer', 'min:1', 'max:'.$totalSesiones],
            'elementos.*.estado' => [
                'nullable',
                'string',
                Rule::in([
                    EstadoAsistencia::Presente->value,
                    EstadoAsistencia::Tardanza->value,
                    EstadoAsistencia::Falta->value,
                ]),
            ],
            'elementos.*.registrado_en' => ['nullable', 'date'],
        ];
    }
}

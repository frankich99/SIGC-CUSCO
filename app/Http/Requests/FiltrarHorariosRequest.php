<?php

namespace App\Http\Requests;

use App\Enums\EstadoCurso;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FiltrarHorariosRequest extends FormRequest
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
            'busqueda' => ['nullable', 'string', 'max:120'],
            'modalidad' => ['nullable', 'string', 'in:todos,all,presencial,virtual,hibrido'],
            'estado' => [
                'nullable',
                'string',
                Rule::in(['todos', 'all', ...array_map(static fn (EstadoCurso $estado): string => $estado->value, EstadoCurso::cases())]),
            ],
            'fecha' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'fecha.date_format' => 'La fecha de consulta debe tener formato AAAA-MM-DD.',
        ];
    }
}

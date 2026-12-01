<?php

namespace App\Http\Requests;

use App\Enums\CourseStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterSchedulesRequest extends FormRequest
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
            'search' => ['nullable', 'string', 'max:120'],
            'modality' => ['nullable', 'string', 'in:all,presencial,virtual,hibrido'],
            'status' => [
                'nullable',
                'string',
                Rule::in(['all', ...array_map(static fn (CourseStatus $s): string => $s->value, CourseStatus::cases())]),
            ],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date.date_format' => 'La fecha de consulta debe tener formato YYYY-MM-DD.',
        ];
    }
}

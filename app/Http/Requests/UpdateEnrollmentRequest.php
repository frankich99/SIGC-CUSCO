<?php

namespace App\Http\Requests;

use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateEnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $enrollment = $this->route('enrollment');

        return $enrollment instanceof Enrollment && Gate::allows('manage', $enrollment);
    }

    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'status' => [
                'required',
                'string',
                Rule::in([
                    EnrollmentStatus::Inscrito->value,
                    EnrollmentStatus::EnCurso->value,
                    EnrollmentStatus::Cancelado->value,
                ]),
            ],
            'final_grade' => ['nullable', 'numeric', 'min:0', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'regex:/^9[0-9]{8}$/'],
            'organizational_unit' => ['nullable', 'string', 'max:100'],
            'position' => ['nullable', 'string', 'max:120'],
            'employment_regime' => ['nullable', 'string', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'El número de celular debe contener exactamente 9 dígitos e iniciar con 9 (ej. 9XXXXXXXX).',
        ];
    }
}

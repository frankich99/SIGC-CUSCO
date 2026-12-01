<?php

namespace App\Http\Requests\Attendance;

use App\Enums\AttendanceStatus;
use App\Models\Course;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class RecordSessionAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $course = $this->route('course');

        return $course instanceof Course && Gate::allows('manageAcademic', $course);
    }

    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'identifier' => ['required', 'string', 'max:50'],
            'status' => [
                'nullable',
                'string',
                Rule::in([
                    AttendanceStatus::Presente->value,
                    AttendanceStatus::Tardanza->value,
                    AttendanceStatus::Falta->value,
                ]),
            ],
            'method' => ['nullable', 'string', 'in:qr_proyeccion,manual,offline_sync'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'identifier.required' => 'Debe ingresar el DNI o código de credencial del participante.',
        ];
    }
}

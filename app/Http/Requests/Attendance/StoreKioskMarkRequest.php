<?php

namespace App\Http\Requests\Attendance;

use App\Models\AttendanceMark;
use App\Models\Course;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreKioskMarkRequest extends FormRequest
{
    public function authorize(): bool
    {
        $course = $this->route('course');

        return $course instanceof Course && Gate::allows('manageAttendance', $course);
    }

    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'identifier' => ['required', 'string', 'max:50'],
            'type' => ['required', Rule::in([AttendanceMark::TYPE_ENTRY, AttendanceMark::TYPE_EXIT])],
            'origin' => ['nullable', Rule::in([AttendanceMark::ORIGIN_DNI_READER, AttendanceMark::ORIGIN_MANUAL])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'identifier.required' => 'Escanee o digite el DNI del servidor.',
        ];
    }
}

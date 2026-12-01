<?php

namespace App\Http\Requests\Attendance;

use App\Models\Course;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StorePermanenceAttendanceRequest extends FormRequest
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
        $totalSessions = $this->totalSessions();

        return [
            'code' => ['required', 'string', 'max:50'],
            'session_number' => ['required', 'integer', 'min:1', 'max:'.$totalSessions],
            'action' => ['nullable', 'string', 'in:auto,check_in,check_out'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $totalSessions = $this->totalSessions();

        return [
            'code.required' => 'El código de barras del DNI o credencial es obligatorio.',
            'session_number.required' => 'Debe especificar el número de sesión.',
            'session_number.min' => 'El número de sesión debe ser al menos 1.',
            'session_number.max' => "El número de sesión no puede ser mayor a {$totalSessions}.",
        ];
    }

    private function totalSessions(): int
    {
        $course = $this->route('course');

        return $course instanceof Course ? max(1, (int) ($course->total_sessions ?: 4)) : 4;
    }
}

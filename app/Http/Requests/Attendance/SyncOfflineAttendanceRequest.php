<?php

namespace App\Http\Requests\Attendance;

use App\Enums\AttendanceStatus;
use App\Models\Course;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SyncOfflineAttendanceRequest extends FormRequest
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
        $course = $this->route('course');
        $totalSessions = $course instanceof Course ? max(1, (int) ($course->total_sessions ?: 4)) : 4;

        return [
            'items' => ['required', 'array', 'max:500'],
            'items.*.identifier' => ['required', 'string', 'max:50'],
            'items.*.session_number' => ['required', 'integer', 'min:1', 'max:'.$totalSessions],
            'items.*.status' => [
                'nullable',
                'string',
                Rule::in([
                    AttendanceStatus::Presente->value,
                    AttendanceStatus::Tardanza->value,
                    AttendanceStatus::Falta->value,
                ]),
            ],
            'items.*.recorded_at' => ['nullable', 'date'],
        ];
    }
}

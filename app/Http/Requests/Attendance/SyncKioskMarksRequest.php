<?php

namespace App\Http\Requests\Attendance;

use App\Models\AttendanceMark;
use App\Models\Course;
use App\Services\AttendancePermanenceService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SyncKioskMarksRequest extends FormRequest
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
            'marks' => ['required', 'array', 'min:1', 'max:'.AttendancePermanenceService::SYNC_MAX_BATCH],
            'marks.*.client_uuid' => ['required', 'uuid', 'distinct'],
            'marks.*.identifier' => ['required', 'string', 'max:50'],
            'marks.*.type' => ['required', Rule::in([AttendanceMark::TYPE_ENTRY, AttendanceMark::TYPE_EXIT])],
            'marks.*.origin' => ['nullable', Rule::in([AttendanceMark::ORIGIN_DNI_READER, AttendanceMark::ORIGIN_MANUAL])],
            'marks.*.captured_at' => ['required', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'marks.max' => 'Envíe como máximo '.AttendancePermanenceService::SYNC_MAX_BATCH.' marcaciones por lote.',
            'marks.*.client_uuid.distinct' => 'El lote tiene marcaciones repetidas.',
        ];
    }
}

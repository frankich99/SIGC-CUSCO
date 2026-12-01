<?php

namespace App\Http\Requests;

use App\Concerns\CourseValidationRules;
use App\Models\Course;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreCourseRequest extends FormRequest
{
    use CourseValidationRules;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user && ($user->isAdmin() || $user->isDocente());
    }

    /**
     * Prepare inputs for validation.
     */
    protected function prepareForValidation(): void
    {
        if (empty($this->code)) {
            $year = date('Y');
            $prefix = "SIGC-{$year}-";
            $latest = Course::where('code', 'like', "{$prefix}%")
                ->orderByDesc('id')
                ->value('code');

            if ($latest && preg_match('/SIGC-\d{4}-(\d+)/', $latest, $matches)) {
                $nextNumber = ((int) $matches[1]) + 1;
            } else {
                $nextNumber = (Course::max('id') ?: 0) + 1;
            }

            $this->merge([
                'code' => $prefix.str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT),
            ]);
        }

        $this->fillInstructorNameFromId();

        if (! $this->has('total_sessions') || is_null($this->input('total_sessions'))) {
            $this->merge(['total_sessions' => 4]);
        }

        if (! $this->has('min_attendance_percentage') || is_null($this->input('min_attendance_percentage'))) {
            $this->merge(['min_attendance_percentage' => 75]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return $this->sharedCourseRules();
    }

    /**
     * Custom messages for validation errors in Spanish.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->sharedCourseMessages();
    }

    /**
     * Validaciones contextuales al crear capacitaciones.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $this->validateNoInstructorScheduleConflict($validator);
        });
    }
}

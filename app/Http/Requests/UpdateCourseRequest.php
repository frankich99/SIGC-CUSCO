<?php

namespace App\Http\Requests;

use App\Concerns\CourseValidationRules;
use App\Enums\CourseStatus;
use App\Models\Course;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateCourseRequest extends FormRequest
{
    use CourseValidationRules;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        /** @var Course|null $course */
        $course = $this->route('course');

        return $user->isDocente() && $course && $course->instructor_id === $user->id;
    }

    /**
     * Prepare inputs for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->fillInstructorNameFromId();

        /** @var Course|null $course */
        $course = $this->route('course');

        if (! $this->has('total_sessions') || is_null($this->input('total_sessions'))) {
            $this->merge(['total_sessions' => $course ? $course->total_sessions : 4]);
        }

        if (! $this->has('min_attendance_percentage') || is_null($this->input('min_attendance_percentage'))) {
            $this->merge(['min_attendance_percentage' => $course ? $course->min_attendance_percentage : 75]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        /** @var Course|null $course */
        $course = $this->route('course');

        return $this->sharedCourseRules($course?->id);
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
     * Reglas de validación contextuales para cursos con acta oficial cerrada y cruce horario.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            /** @var Course|null $course */
            $course = $this->route('course');

            if ($course && $course->isActaClosed()) {
                if ($this->has('total_sessions') && (int) $this->input('total_sessions') !== (int) $course->total_sessions) {
                    $validator->errors()->add('total_sessions', 'No se puede modificar el número de sesiones porque el acta oficial ya está cerrada.');
                }

                if ($this->has('min_attendance_percentage') && (float) $this->input('min_attendance_percentage') !== (float) $course->min_attendance_percentage) {
                    $validator->errors()->add('min_attendance_percentage', 'No se puede modificar el porcentaje mínimo de asistencia porque el acta oficial ya está cerrada.');
                }

                $statusValue = $this->input('status');
                if ($statusValue && $statusValue !== CourseStatus::Concluido->value) {
                    $validator->errors()->add('status', 'No se puede cambiar el estado de un curso con acta cerrada. Debe reabrir el acta previamente.');
                }
            }

            $this->validateNoInstructorScheduleConflict($validator, $course?->id);
        });
    }
}

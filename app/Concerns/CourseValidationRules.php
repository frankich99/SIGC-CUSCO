<?php

namespace App\Concerns;

use App\Enums\CourseStatus;
use App\Models\Course;
use App\Models\User;
use App\Services\CourseScheduleService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

trait CourseValidationRules
{
    /**
     * Reglas de validación compartidas para crear o actualizar capacitaciones.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    protected function sharedCourseRules(?int $ignoreCourseId = null): array
    {
        $codeRule = $ignoreCourseId === null
            ? 'unique:courses,code'
            : Rule::unique('courses', 'code')->ignore($ignoreCourseId);

        return [
            'code' => ['nullable', 'string', 'max:50', $codeRule],
            'pdp_code' => ['nullable', 'string', 'max:50'],
            'pdp_year' => ['nullable', 'integer', 'min:2020', 'max:2050'],
            'pdp_category' => ['nullable', 'string', 'max:100'],
            'modality' => ['nullable', 'string', 'in:presencial,virtual,hibrido'],
            'course_type' => ['nullable', 'string', 'in:interno,externo'],
            'budget_allocated' => ['nullable', 'numeric', 'min:0'],
            'budget_executed' => ['nullable', 'numeric', 'min:0'],
            'virtual_meeting_url' => ['nullable', 'url:http,https', 'max:500'],
            'title' => ['required', 'string', 'max:255'],
            'institution' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'instructor_id' => ['nullable', 'integer', 'exists:users,id'],
            'instructor_name' => ['required', 'string', 'max:200'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'hours' => ['required', 'integer', 'min:1'],
            'total_sessions' => ['required', 'integer', 'min:1', 'max:200'],
            'min_attendance_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'capacity' => ['required', 'integer', 'min:1'],
            'status' => ['required', Rule::enum(CourseStatus::class)],
        ];
    }

    /**
     * Mensajes de validación en español compartidos para capacitaciones.
     *
     * @return array<string, string>
     */
    protected function sharedCourseMessages(): array
    {
        return [
            'title.required' => 'El título de la capacitación es obligatorio.',
            'instructor_id.integer' => 'El identificador del docente seleccionado no es válido.',
            'instructor_id.exists' => 'El docente seleccionado no existe en el sistema.',
            'instructor_name.required' => 'Debe ingresar el nombre del ponente o docente responsable.',
            'virtual_meeting_url.url' => 'El enlace a la sala virtual debe comenzar con http:// o https://.',
            'start_date.required' => 'La fecha de inicio es obligatoria.',
            'end_date.required' => 'La fecha de fin es obligatoria.',
            'end_date.after_or_equal' => 'La fecha de fin no puede ser anterior a la fecha de inicio.',
            'hours.required' => 'Las horas académicas son obligatorias.',
            'hours.min' => 'Las horas académicas deben ser mayores a 0.',
            'total_sessions.required' => 'El número de sesiones es obligatorio.',
            'total_sessions.min' => 'Debe haber al menos 1 sesión programada.',
            'min_attendance_percentage.required' => 'El porcentaje mínimo de asistencia es obligatorio.',
            'min_attendance_percentage.min' => 'El porcentaje de asistencia no puede ser menor a 0.',
            'min_attendance_percentage.max' => 'El porcentaje de asistencia no puede superar el 100%.',
            'capacity.required' => 'El límite de vacantes es obligatorio.',
            'capacity.min' => 'El límite de vacantes debe ser un número positivo mayor a 0.',
            'status.required' => 'El estado del curso es obligatorio.',
        ];
    }

    /**
     * Hidrata el nombre del docente cuando llega solo `instructor_id` válido.
     */
    protected function fillInstructorNameFromId(): void
    {
        if (empty($this->instructor_name) && is_numeric($this->instructor_id)) {
            $user = User::find((int) $this->instructor_id);
            if ($user instanceof User) {
                $this->merge([
                    'instructor_name' => trim("{$user->name} {$user->paterno} {$user->materno}") ?: $user->name,
                ]);
            }
        }
    }

    /**
     * Verifica que el docente asignado no tenga cruce horario con otro curso activo.
     */
    protected function validateNoInstructorScheduleConflict(Validator $validator, ?int $ignoreCourseId = null): void
    {
        if (! $validator->errors()->isEmpty() || ! is_numeric($this->input('instructor_id'))) {
            return;
        }

        $candidate = new Course([
            'instructor_id' => (int) $this->input('instructor_id'),
            'modality' => $this->input('modality') ?: 'presencial',
            'status' => $this->input('status'),
            'start_date' => $this->input('start_date'),
            'end_date' => $this->input('end_date'),
            'hours' => (int) $this->input('hours'),
            'total_sessions' => (int) ($this->input('total_sessions') ?: 4),
            'virtual_meeting_url' => $this->input('virtual_meeting_url'),
        ]);

        $conflict = app(CourseScheduleService::class)->findInstructorConflict($candidate, $ignoreCourseId);
        if ($conflict !== null) {
            $validator->errors()->add(
                'instructor_id',
                "El docente seleccionado ya tiene cruce de horario con la capacitación {$conflict->code} ({$conflict->title}).",
            );
        }
    }
}

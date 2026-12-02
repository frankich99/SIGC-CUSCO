<?php

namespace App\Http\Requests;

use App\Models\Course;
use App\Services\CourseCertificateConfigService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateCourseCertificateConfigRequest extends FormRequest
{
    public function authorize(): bool
    {
        $course = $this->route('course');

        return $course instanceof Course && Gate::allows('manageAcademic', $course);
    }

    protected function prepareForValidation(): void
    {
        $booleanFields = array_merge(
            CourseCertificateConfigService::TOGGLE_FIELDS,
            [
                'clear_logo_image',
                'clear_background_image',
                'clear_instructor_signature_image',
                'clear_director_signature_image',
            ],
        );

        $normalized = [];

        foreach ($booleanFields as $field) {
            if ($this->has($field)) {
                $normalized[$field] = filter_var($this->input($field), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? false;
            }
        }

        if ($this->has('custom_modules') && is_string($this->input('custom_modules'))) {
            $decoded = json_decode((string) $this->input('custom_modules'), true);
            if (is_array($decoded)) {
                $normalized['custom_modules'] = $decoded;
            }
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'document_label' => ['required', 'string', 'max:60'],
            'subtitle_text' => ['nullable', 'string', 'max:255'],
            'institution_header' => ['nullable', 'string', 'max:255'],
            'institution_subheader' => ['nullable', 'string', 'max:255'],
            'body_text' => ['nullable', 'string', 'max:1500'],
            'honors_text' => ['nullable', 'string', 'max:255'],
            'issue_city' => ['required', 'string', 'max:120'],
            'issue_date_override' => ['nullable', 'date'],
            'footer_note' => ['nullable', 'string', 'max:255'],
            'instructor_signer_name' => ['nullable', 'string', 'max:255'],
            'instructor_signer_title' => ['nullable', 'string', 'max:255'],
            'director_signer_name' => ['nullable', 'string', 'max:255'],
            'director_signer_title' => ['nullable', 'string', 'max:255'],
            'primary_color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'accent_color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'border_style' => ['required', 'string', 'in:clasico,moderno,minimal,diplomado,corporativo,vanguardia'],
            'theme_source_key' => ['nullable', 'string', 'max:50'],

            'logo_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'background_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'instructor_signature_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'director_signature_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],

            'clear_logo_image' => ['sometimes', 'boolean'],
            'clear_background_image' => ['sometimes', 'boolean'],
            'clear_instructor_signature_image' => ['sometimes', 'boolean'],
            'clear_director_signature_image' => ['sometimes', 'boolean'],

            'show_institution_logo' => ['required', 'boolean'],
            'show_watermark' => ['required', 'boolean'],
            'show_gold_seal' => ['required', 'boolean'],
            'show_student_dni' => ['required', 'boolean'],
            'show_hours' => ['required', 'boolean'],
            'show_dates' => ['required', 'boolean'],
            'show_grade' => ['required', 'boolean'],
            'show_attendance' => ['required', 'boolean'],
            'show_modules' => ['required', 'boolean'],
            'show_qr' => ['required', 'boolean'],
            'show_hash' => ['required', 'boolean'],
            'show_instructor_signature' => ['required', 'boolean'],
            'show_director_signature' => ['required', 'boolean'],
            'show_stamps' => ['required', 'boolean'],

            'custom_modules' => ['nullable', 'array', 'max:20'],
            'custom_modules.*.number' => ['required', 'string', 'max:40'],
            'custom_modules.*.title' => ['required', 'string', 'max:200'],
            'custom_modules.*.hours' => ['required', 'string', 'max:40'],
            'custom_modules.*.topics' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'document_label.required' => 'La etiqueta principal del documento es obligatoria (ej. CERTIFICADO o DIPLOMA).',
            'issue_city.required' => 'La ciudad de emisión es obligatoria.',
            'primary_color.regex' => 'El color principal debe estar en formato hexadecimal válido (#RRGGBB).',
            'accent_color.regex' => 'El color de acento debe estar en formato hexadecimal válido (#RRGGBB).',
            'logo_image.image' => 'El escudo/logo debe ser una imagen válida (PNG, JPG o WEBP).',
            'logo_image.max' => 'El escudo/logo no debe superar los 2 MB.',
            'background_image.image' => 'La imagen de fondo debe ser un archivo de imagen válido (PNG, JPG o WEBP).',
            'background_image.max' => 'La imagen de fondo no debe superar los 2 MB.',
            'instructor_signature_image.image' => 'La firma del docente debe ser una imagen válida (PNG, JPG o WEBP).',
            'director_signature_image.image' => 'La firma institucional debe ser una imagen válida (PNG, JPG o WEBP).',
        ];
    }
}

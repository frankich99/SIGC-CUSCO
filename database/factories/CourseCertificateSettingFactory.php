<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\CourseCertificateSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CourseCertificateSetting>
 */
class CourseCertificateSettingFactory extends Factory
{
    protected $model = CourseCertificateSetting::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'document_label' => 'CERTIFICADO',
            'subtitle_text' => 'DE APROBACIÓN Y COMPETENCIA PROFESIONAL',
            'institution_header' => 'Municipalidad Distrital de San Jerónimo',
            'institution_subheader' => 'Oficina de Capacitación y Desarrollo de Personal',
            'issue_city' => 'Cusco',
            'primary_color' => '#1a6b8a',
            'accent_color' => '#c99c2e',
            'border_style' => 'clasico',
            'show_institution_logo' => true,
            'show_watermark' => true,
            'show_gold_seal' => true,
            'show_student_dni' => true,
            'show_hours' => true,
            'show_dates' => true,
            'show_grade' => true,
            'show_attendance' => true,
            'show_modules' => true,
            'show_qr' => true,
            'show_hash' => true,
            'show_instructor_signature' => true,
            'show_director_signature' => true,
            'show_stamps' => true,
        ];
    }
}

<?php

namespace App\Services;

use App\Models\Course;
use App\Models\CourseCertificateSetting;
use App\Models\CourseMaterial;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CourseCertificateConfigService
{
    public const STORAGE_DISK = 'public';

    /**
     * Mapeo uniforme de campos de imagen subidos por curso.
     *
     * @var array<string, array{column: string, clear: string, subdir: string}>
     */
    private const IMAGE_FIELDS = [
        'logo_image' => [
            'column' => 'logo_path',
            'clear' => 'clear_logo_image',
            'subdir' => 'logos',
        ],
        'background_image' => [
            'column' => 'background_path',
            'clear' => 'clear_background_image',
            'subdir' => 'backgrounds',
        ],
        'instructor_signature_image' => [
            'column' => 'instructor_signature_path',
            'clear' => 'clear_instructor_signature_image',
            'subdir' => 'signatures',
        ],
        'director_signature_image' => [
            'column' => 'director_signature_path',
            'clear' => 'clear_director_signature_image',
            'subdir' => 'signatures',
        ],
    ];

    /**
     * Banderas booleanas de visibilidad configurables por el usuario.
     *
     * @var list<string>
     */
    public const TOGGLE_FIELDS = [
        'show_institution_logo',
        'show_watermark',
        'show_gold_seal',
        'show_student_dni',
        'show_hours',
        'show_dates',
        'show_grade',
        'show_attendance',
        'show_modules',
        'show_qr',
        'show_hash',
        'show_instructor_signature',
        'show_director_signature',
        'show_stamps',
    ];

    /**
     * Extrae módulos curriculares reales desde los materiales y descripción del curso,
     * o genera una estructura base vinculada al programa si aún no hay temario cargado.
     *
     * @return array<int, array{number: string, title: string, hours: string, topics: string}>
     */
    public function extractCourseSyllabusModules(Course $course): array
    {
        $course->loadMissing('materials');

        $roman = ['I', 'II', 'III', 'IV', 'V', 'VI'];
        $materials = $course->materials->take(6)->values();

        if ($materials->isNotEmpty()) {
            $count = $materials->count();
            $hoursEach = max(2, (int) round(($course->hours ?: 24) / $count));

            return $materials->map(function (CourseMaterial $material, int $idx) use ($roman, $hoursEach): array {
                $numeral = $roman[$idx] ?? (string) ($idx + 1);
                $topics = trim((string) ($material->description ?? ''));
                if ($topics === '') {
                    $topics = "Desarrollo del recurso {$material->type} sobre {$material->title}.";
                }

                return [
                    'number' => "MÓDULO {$numeral}",
                    'title' => $material->title,
                    'hours' => "{$hoursEach} hrs.",
                    'topics' => $topics,
                ];
            })->all();
        }

        $description = trim((string) ($course->description ?? ''));
        if ($description !== '') {
            $lines = preg_split('/\r?\n|(?<=[.;])\s+/', $description) ?: [];
            $cleaned = array_values(array_filter(array_map(function (string $item): string {
                return trim((string) preg_replace('/^[\-\*\•\d\.\)\s]+/', '', $item));
            }, $lines), fn (string $line): bool => mb_strlen($line) >= 12));

            if (count($cleaned) >= 2) {
                $chunks = array_slice($cleaned, 0, 4);
                $hoursEach = max(2, (int) round(($course->hours ?: 24) / count($chunks)));
                $modules = [];

                foreach ($chunks as $idx => $segment) {
                    $numeral = $roman[$idx] ?? (string) ($idx + 1);
                    $shortTitle = mb_strlen($segment) > 64 ? mb_substr($segment, 0, 61).'...' : $segment;

                    $modules[] = [
                        'number' => "MÓDULO {$numeral}",
                        'title' => $shortTitle,
                        'hours' => "{$hoursEach} hrs.",
                        'topics' => $segment,
                    ];
                }

                return $modules;
            }
        }

        return CertificateService::getCourseModules($course);
    }

    /**
     * Genera la configuración base recuperada directamente desde los datos y tema del curso.
     *
     * @return array<string, mixed>
     */
    public function defaultsForCourse(Course $course): array
    {
        $course->loadMissing(['instructor', 'materials']);

        $institution = trim((string) ($course->institution ?: 'Municipalidad Distrital de San Jerónimo'));
        $modules = $this->extractCourseSyllabusModules($course);

        return [
            'document_label' => 'CERTIFICADO',
            'subtitle_text' => 'DE APROBACIÓN Y COMPETENCIA PROFESIONAL',
            'institution_header' => $institution,
            'institution_subheader' => 'Oficina de Capacitación y Desarrollo de Personal',
            'body_text' => 'Por haber aprobado satisfactoriamente el evento de capacitación académica institucional organizado por la entidad, cumpliendo con los requisitos de evaluación y asistencia exigidos:',
            'honors_text' => 'Acreditación Oficial de Desarrollo de Capacidades',
            'issue_city' => 'Cusco',
            'issue_date_override' => null,
            'footer_note' => 'Documento emitido bajo estándares académicos y verificación criptográfica permanente SHA-256.',
            'instructor_signer_name' => $course->instructor_display_name,
            'instructor_signer_title' => 'Docente Responsable / Ponente',
            'director_signer_name' => 'Dirección de Capacitación',
            'director_signer_title' => $institution,
            'primary_color' => '#1a6b8a',
            'accent_color' => '#c99c2e',
            'border_style' => 'clasico',
            'theme_source_key' => 'mdsj',
            'logo_url' => '/images/mdsj/escudo.webp',
            'background_url' => null,
            'instructor_signature_url' => null,
            'director_signature_url' => null,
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
            'modules' => $modules,
        ];
    }

    /**
     * Resuelve la configuración efectiva de certificado para este curso combinando
     * los valores guardados de forma independiente con los valores recuperados del curso.
     *
     * @return array<string, mixed>
     */
    public function resolveForRender(Course $course): array
    {
        $course->loadMissing(['certificateSetting', 'materials', 'instructor']);
        $defaults = $this->defaultsForCourse($course);
        $setting = $course->certificateSetting;

        if (! $setting) {
            return $defaults;
        }

        $resolved = [
            'document_label' => $setting->document_label ?: $defaults['document_label'],
            'subtitle_text' => $setting->subtitle_text ?: $defaults['subtitle_text'],
            'institution_header' => $setting->institution_header ?: $defaults['institution_header'],
            'institution_subheader' => $setting->institution_subheader ?: $defaults['institution_subheader'],
            'body_text' => $setting->body_text ?: $defaults['body_text'],
            'honors_text' => $setting->honors_text ?: $defaults['honors_text'],
            'issue_city' => $setting->issue_city ?: $defaults['issue_city'],
            'issue_date_override' => $setting->issue_date_override?->format('Y-m-d'),
            'footer_note' => $setting->footer_note ?: $defaults['footer_note'],
            'instructor_signer_name' => $setting->instructor_signer_name ?: $defaults['instructor_signer_name'],
            'instructor_signer_title' => $setting->instructor_signer_title ?: $defaults['instructor_signer_title'],
            'director_signer_name' => $setting->director_signer_name ?: $defaults['director_signer_name'],
            'director_signer_title' => $setting->director_signer_title ?: $defaults['director_signer_title'],
            'primary_color' => $setting->primary_color ?: $defaults['primary_color'],
            'accent_color' => $setting->accent_color ?: $defaults['accent_color'],
            'border_style' => $setting->border_style ?: $defaults['border_style'],
            'theme_source_key' => $setting->theme_source_key ?: $defaults['theme_source_key'],
            'logo_url' => $setting->logo_url ?: $defaults['logo_url'],
            'background_url' => $setting->background_url,
            'instructor_signature_url' => $setting->instructor_signature_url,
            'director_signature_url' => $setting->director_signature_url,
            'modules' => ! empty($setting->custom_modules) ? $setting->custom_modules : $defaults['modules'],
        ];

        foreach (self::TOGGLE_FIELDS as $field) {
            $resolved[$field] = (bool) $setting->getAttribute($field);
        }

        return $resolved;
    }

    /**
     * Guarda o actualiza de forma aislada la configuración de certificado de un curso/evento.
     *
     * @param  array<string, mixed>  $validated
     * @param  array<string, UploadedFile|null>  $files
     */
    public function upsert(Course $course, array $validated, array $files = []): CourseCertificateSetting
    {
        return DB::transaction(function () use ($course, $validated, $files): CourseCertificateSetting {
            $setting = $course->certificateSetting()->firstOrNew(['course_id' => $course->id]);

            $scalarFields = [
                'document_label',
                'subtitle_text',
                'institution_header',
                'institution_subheader',
                'body_text',
                'honors_text',
                'issue_city',
                'issue_date_override',
                'footer_note',
                'instructor_signer_name',
                'instructor_signer_title',
                'director_signer_name',
                'director_signer_title',
                'primary_color',
                'accent_color',
                'border_style',
                'theme_source_key',
                'custom_modules',
            ];

            foreach ($scalarFields as $field) {
                if (array_key_exists($field, $validated)) {
                    $setting->setAttribute($field, $validated[$field]);
                }
            }

            foreach (self::TOGGLE_FIELDS as $field) {
                if (array_key_exists($field, $validated)) {
                    $setting->setAttribute($field, (bool) $validated[$field]);
                }
            }

            $disk = Storage::disk(self::STORAGE_DISK);

            foreach (self::IMAGE_FIELDS as $inputKey => $meta) {
                $column = $meta['column'];
                $clearKey = $meta['clear'];
                $oldPath = $setting->getAttribute($column);

                $file = $files[$inputKey] ?? null;
                if ($file instanceof UploadedFile) {
                    $newPath = $file->store("certificates/courses/{$course->id}/{$meta['subdir']}", self::STORAGE_DISK);
                    if (is_string($oldPath) && $oldPath !== '' && $disk->exists($oldPath)) {
                        $disk->delete($oldPath);
                    }
                    $setting->setAttribute($column, $newPath);

                    continue;
                }

                if (! empty($validated[$clearKey])) {
                    if (is_string($oldPath) && $oldPath !== '' && $disk->exists($oldPath)) {
                        $disk->delete($oldPath);
                    }
                    $setting->setAttribute($column, null);
                }
            }

            $setting->save();

            return $setting->fresh() ?? $setting;
        });
    }

    /**
     * Restaura textos, ponente, institución y módulos desde los datos actuales del curso.
     */
    public function resetFromCourse(Course $course): CourseCertificateSetting
    {
        $defaults = $this->defaultsForCourse($course);

        return $this->upsert($course, [
            'document_label' => $defaults['document_label'],
            'subtitle_text' => $defaults['subtitle_text'],
            'institution_header' => $defaults['institution_header'],
            'institution_subheader' => $defaults['institution_subheader'],
            'body_text' => $defaults['body_text'],
            'honors_text' => $defaults['honors_text'],
            'issue_city' => $defaults['issue_city'],
            'issue_date_override' => null,
            'footer_note' => $defaults['footer_note'],
            'instructor_signer_name' => $defaults['instructor_signer_name'],
            'instructor_signer_title' => $defaults['instructor_signer_title'],
            'director_signer_name' => $defaults['director_signer_name'],
            'director_signer_title' => $defaults['director_signer_title'],
            'custom_modules' => $defaults['modules'],
        ]);
    }
}

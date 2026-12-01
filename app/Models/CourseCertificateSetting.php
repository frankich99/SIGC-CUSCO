<?php

namespace App\Models;

use Database\Factories\CourseCertificateSettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $course_id
 * @property string $document_label
 * @property string|null $subtitle_text
 * @property string|null $institution_header
 * @property string|null $institution_subheader
 * @property string|null $body_text
 * @property string|null $honors_text
 * @property string $issue_city
 * @property Carbon|null $issue_date_override
 * @property string|null $footer_note
 * @property string|null $instructor_signer_name
 * @property string|null $instructor_signer_title
 * @property string|null $director_signer_name
 * @property string|null $director_signer_title
 * @property string $primary_color
 * @property string $accent_color
 * @property string $border_style
 * @property string|null $theme_source_key
 * @property string|null $logo_path
 * @property string|null $background_path
 * @property string|null $instructor_signature_path
 * @property string|null $director_signature_path
 * @property bool $show_institution_logo
 * @property bool $show_watermark
 * @property bool $show_gold_seal
 * @property bool $show_student_dni
 * @property bool $show_hours
 * @property bool $show_dates
 * @property bool $show_grade
 * @property bool $show_attendance
 * @property bool $show_modules
 * @property bool $show_qr
 * @property bool $show_hash
 * @property bool $show_instructor_signature
 * @property bool $show_director_signature
 * @property bool $show_stamps
 * @property array<int, array{number: string, title: string, hours: string, topics: string}>|null $custom_modules
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string|null $logo_url
 * @property-read string|null $background_url
 * @property-read string|null $instructor_signature_url
 * @property-read string|null $director_signature_url
 * @property-read Course $course
 */
class CourseCertificateSetting extends Model
{
    /** @use HasFactory<CourseCertificateSettingFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'course_id',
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
        'logo_path',
        'background_path',
        'instructor_signature_path',
        'director_signature_path',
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
        'custom_modules',
    ];

    /**
     * @var list<string>
     */
    protected $appends = [
        'logo_url',
        'background_url',
        'instructor_signature_url',
        'director_signature_url',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'issue_date_override' => 'date:Y-m-d',
            'show_institution_logo' => 'boolean',
            'show_watermark' => 'boolean',
            'show_gold_seal' => 'boolean',
            'show_student_dni' => 'boolean',
            'show_hours' => 'boolean',
            'show_dates' => 'boolean',
            'show_grade' => 'boolean',
            'show_attendance' => 'boolean',
            'show_modules' => 'boolean',
            'show_qr' => 'boolean',
            'show_hash' => 'boolean',
            'show_instructor_signature' => 'boolean',
            'show_director_signature' => 'boolean',
            'show_stamps' => 'boolean',
            'custom_modules' => 'array',
        ];
    }

    /**
     * Curso al que pertenece esta configuración independiente.
     *
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function getLogoUrlAttribute(): ?string
    {
        return self::publicStorageUrl($this->logo_path);
    }

    public function getBackgroundUrlAttribute(): ?string
    {
        return self::publicStorageUrl($this->background_path);
    }

    public function getInstructorSignatureUrlAttribute(): ?string
    {
        return self::publicStorageUrl($this->instructor_signature_path);
    }

    public function getDirectorSignatureUrlAttribute(): ?string
    {
        return self::publicStorageUrl($this->director_signature_path);
    }

    public static function publicStorageUrl(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }

        if (str_starts_with($path, '/') || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return '/storage/'.ltrim($path, '/');
    }
}

<?php

use App\Enums\CourseStatus;
use App\Enums\UserRole;
use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\CertificateService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('course instructor or admin can customize certificate settings and upload assets independently per course', function () {
    Storage::fake('public');

    $docente = User::factory()->create(['role' => UserRole::Docente]);
    $otherDocente = User::factory()->create(['role' => UserRole::Docente]);

    $courseA = Course::factory()->create([
        'instructor_id' => $docente->id,
        'title' => 'Contrataciones del Estado 2026',
        'institution' => 'Municipalidad Distrital de San Jerónimo',
        'status' => CourseStatus::EnCurso,
    ]);

    $courseB = Course::factory()->create([
        'instructor_id' => $otherDocente->id,
        'title' => 'Planeamiento Estratégico CEPLAN',
        'institution' => 'Gobierno Regional Cusco',
        'status' => CourseStatus::EnCurso,
    ]);

    $logo = UploadedFile::fake()->image('logo.png', 200, 200);
    $signature = UploadedFile::fake()->image('firma_docente.png', 300, 120);

    $this->actingAs($docente)
        ->post(route('courses.certificate-config.update', $courseA), [
            'document_label' => 'DIPLOMA DE ESPECIALIZACIÓN',
            'subtitle_text' => 'GESTIÓN PÚBLICA MUNICIPAL',
            'institution_header' => 'Gerencia de Administración MDSJ',
            'institution_subheader' => 'Unidad de Recursos Humanos',
            'body_text' => 'Por haber culminado y aprobado exitosamente el programa especializado:',
            'honors_text' => 'Mención Honrosa',
            'issue_city' => 'San Jerónimo, Cusco',
            'footer_note' => 'Registro PDP N.º 045-2026',
            'instructor_signer_name' => 'Mg. Ana Quispe',
            'instructor_signer_title' => 'Especialista Contrataciones',
            'director_signer_name' => 'CPC Luis Huamán',
            'director_signer_title' => 'Gerente Municipal',
            'primary_color' => '#800020',
            'accent_color' => '#b45309',
            'border_style' => 'moderno',
            'theme_source_key' => 'unsaac',
            'logo_image' => $logo,
            'instructor_signature_image' => $signature,
            'show_institution_logo' => true,
            'show_watermark' => false,
            'show_gold_seal' => true,
            'show_student_dni' => false,
            'show_hours' => true,
            'show_dates' => true,
            'show_grade' => false,
            'show_attendance' => true,
            'show_modules' => true,
            'show_qr' => true,
            'show_hash' => true,
            'show_instructor_signature' => true,
            'show_director_signature' => false,
            'show_stamps' => true,
            'custom_modules' => [
                [
                    'number' => 'MÓDULO ÚNICO',
                    'title' => 'Ley General de Contrataciones Públicas',
                    'hours' => '24 hrs.',
                    'topics' => 'Actuaciones preparatorias, selección y ejecución contractual.',
                ],
            ],
        ])
        ->assertRedirect();

    $courseA->refresh()->load('certificateSetting');
    $courseB->refresh()->load('certificateSetting');

    expect($courseA->certificateSetting)->not->toBeNull();
    expect($courseA->certificateSetting->document_label)->toBe('DIPLOMA DE ESPECIALIZACIÓN');
    expect($courseA->certificateSetting->primary_color)->toBe('#800020');
    expect($courseA->certificateSetting->show_grade)->toBeFalse();
    expect($courseA->certificateSetting->show_student_dni)->toBeFalse();
    expect($courseA->certificateSetting->show_watermark)->toBeFalse();
    expect($courseA->certificateSetting->custom_modules)->toHaveCount(1);

    Storage::disk('public')->assertExists((string) $courseA->certificateSetting->logo_path);
    Storage::disk('public')->assertExists((string) $courseA->certificateSetting->instructor_signature_path);

    // El curso B permanece completamente independiente y no fue alterado
    expect($courseB->certificateSetting)->toBeNull();

    // Otro docente no asignado y un participante común reciben 403
    $this->actingAs($otherDocente)
        ->post(route('courses.certificate-config.update', $courseA), [
            'document_label' => 'HACKED',
            'issue_city' => 'Cusco',
            'primary_color' => '#111111',
            'accent_color' => '#222222',
            'border_style' => 'minimal',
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
        ])
        ->assertForbidden();

    // Limpiar imagen subida desde la acción de actualización
    $oldLogoPath = (string) $courseA->certificateSetting->logo_path;

    $this->actingAs($docente)
        ->post(route('courses.certificate-config.update', $courseA), [
            'document_label' => 'CERTIFICADO',
            'issue_city' => 'Cusco',
            'primary_color' => '#3484a5',
            'accent_color' => '#c99c2e',
            'border_style' => 'clasico',
            'clear_logo_image' => true,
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
        ])
        ->assertRedirect();

    $courseA->refresh()->load('certificateSetting');
    expect($courseA->certificateSetting->logo_path)->toBeNull();
    Storage::disk('public')->assertMissing($oldLogoPath);
});

test('can recover course data and materials as certificate syllabus defaults', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $course = Course::factory()->create([
        'title' => 'Tributación Municipal Práctica',
        'institution' => 'MDSJ Cusco',
        'hours' => 30,
        'status' => CourseStatus::EnCurso,
    ]);

    CourseMaterial::factory()->create([
        'course_id' => $course->id,
        'title' => 'Impuesto Predial y Arbitrios',
        'type' => 'documento',
        'description' => 'Cálculo de base imponible y exoneraciones municipales.',
    ]);

    CourseMaterial::factory()->create([
        'course_id' => $course->id,
        'title' => 'Fiscalización Tributaria Digital',
        'type' => 'diapositiva',
        'description' => 'Auditoría electrónica y notificación casilla.',
    ]);

    $this->actingAs($admin)
        ->post(route('courses.certificate-config.reset', $course))
        ->assertRedirect();

    $setting = $course->fresh()->certificateSetting;
    expect($setting)->not->toBeNull();
    expect($setting->institution_header)->toBe('MDSJ Cusco');
    expect($setting->custom_modules)->toHaveCount(2);
    expect($setting->custom_modules[0]['title'])->toBe('Impuesto Predial y Arbitrios');
});

test('permanent certificate QR verifies without expiration, protects DNI PII, and rejects tampered signatures', function () {
    $course = Course::factory()->create([
        'status' => CourseStatus::Concluido,
        'hours' => 24,
    ]);

    $enrollment = Enrollment::create([
        'course_id' => $course->id,
        'dni' => '44556677',
        'nombres' => 'MARIA',
        'paterno' => 'TORRES',
        'email' => 'maria@example.com',
        'status' => 'aprobado',
        'final_grade' => 18,
        'certificate_code' => 'CERT-2026-UNSAAC-001-0001',
        'certificate_issued_at' => now()->subYears(3),
    ]);
    $enrollment->update([
        'certificate_hash' => CertificateService::sign($enrollment->load('course')),
    ]);

    $payload = CertificateService::getCertificatePayload($enrollment->refresh());
    $sig = (string) $payload['qr_signature'];

    expect($sig)->not->toBeEmpty();
    expect($payload['verification_url'])->toContain('/certificates/verify/CERT-2026-UNSAAC-001-0001?sig='.$sig);
    expect($payload['verification_url'])->not->toContain('44556677');
    expect($payload['qr_permanent'])->toBeTrue();

    // Incluso tras 3 años emitida, la redirección permanente funciona sin expirar
    $this->get(route('certificates.verify', ['code' => $enrollment->certificate_code, 'sig' => $sig]))
        ->assertRedirect(route('certificates.index', [
            'code' => $enrollment->certificate_code,
            'sig' => $sig,
        ]));

    // Consulta anónima con QR válido verifica firma y enmascara el DNI
    $this->getJson("/api/certificates/lookup?code={$enrollment->certificate_code}&sig={$sig}")
        ->assertOk()
        ->assertJson([
            'success' => true,
            'dni' => '****6677',
            'qr_signature_valid' => true,
        ]);

    // Un ?sig= alterado se rechaza con 422
    $this->getJson("/api/certificates/lookup?code={$enrollment->certificate_code}&sig=".str_repeat('0', 32))
        ->assertStatus(422)
        ->assertJson([
            'success' => false,
            'qr_signature_valid' => false,
        ]);
});

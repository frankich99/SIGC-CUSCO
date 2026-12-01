<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('course_certificate_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->unique()->constrained('courses')->cascadeOnDelete();

            $table->string('document_label', 60)->default('CERTIFICADO');
            $table->string('subtitle_text', 255)->nullable();
            $table->string('institution_header', 255)->nullable();
            $table->string('institution_subheader', 255)->nullable();
            $table->text('body_text')->nullable();
            $table->string('honors_text', 255)->nullable();
            $table->string('issue_city', 120)->default('Cusco');
            $table->date('issue_date_override')->nullable();
            $table->string('footer_note', 255)->nullable();

            $table->string('instructor_signer_name', 255)->nullable();
            $table->string('instructor_signer_title', 255)->nullable();
            $table->string('director_signer_name', 255)->nullable();
            $table->string('director_signer_title', 255)->nullable();

            $table->string('primary_color', 20)->default('#1a6b8a');
            $table->string('accent_color', 20)->default('#c99c2e');
            $table->string('border_style', 30)->default('clasico');
            $table->string('theme_source_key', 50)->nullable();

            $table->string('logo_path', 500)->nullable();
            $table->string('background_path', 500)->nullable();
            $table->string('instructor_signature_path', 500)->nullable();
            $table->string('director_signature_path', 500)->nullable();

            $table->boolean('show_institution_logo')->default(true);
            $table->boolean('show_watermark')->default(true);
            $table->boolean('show_gold_seal')->default(true);
            $table->boolean('show_student_dni')->default(true);
            $table->boolean('show_hours')->default(true);
            $table->boolean('show_dates')->default(true);
            $table->boolean('show_grade')->default(true);
            $table->boolean('show_attendance')->default(true);
            $table->boolean('show_modules')->default(true);
            $table->boolean('show_qr')->default(true);
            $table->boolean('show_hash')->default(true);
            $table->boolean('show_instructor_signature')->default(true);
            $table->boolean('show_director_signature')->default(true);
            $table->boolean('show_stamps')->default(true);

            $table->json('custom_modules')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('course_certificate_settings');
    }
};

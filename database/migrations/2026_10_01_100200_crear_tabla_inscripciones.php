<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Crea la tabla de inscripciones de participantes por curso.
     */
    public function up(): void
    {
        Schema::create('inscripciones', function (Blueprint $tabla): void {
            $tabla->id();
            $tabla->foreignId('curso_id')->constrained('cursos')->cascadeOnDelete();
            $tabla->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $tabla->string('codigo_credencial', 50)->nullable()->index();
            $tabla->string('dni', 8)->index();
            $tabla->string('nombres');
            $tabla->string('paterno');
            $tabla->string('materno')->nullable();
            $tabla->string('correo');
            $tabla->string('telefono', 20)->nullable();
            $tabla->string('unidad_organica', 100)->nullable()->index();
            $tabla->string('cargo', 120)->nullable();
            $tabla->string('regimen_laboral', 50)->nullable();
            $tabla->string('estado', 20)->default('inscrito');
            $tabla->unsignedInteger('sesiones_asistidas')->default(0);
            $tabla->decimal('nota_final', 4, 2)->nullable();
            $tabla->string('codigo_certificado')->nullable()->unique();
            $tabla->string('hash_certificado', 64)->nullable();
            $tabla->timestamp('certificado_emitido_en')->nullable();
            $tabla->timestamps();

            $tabla->unique(['curso_id', 'dni'], 'unica_inscripcion_curso_dni');
        });
    }

    /**
     * Elimina la tabla de inscripciones.
     */
    public function down(): void
    {
        Schema::dropIfExists('inscripciones');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Crea las tablas de registros de asistencia por sesión, marcas de kiosco y escaneos no inscritos.
     */
    public function up(): void
    {
        Schema::create('registros_asistencia', function (Blueprint $tabla): void {
            $tabla->id();
            $tabla->foreignId('curso_id')->constrained('cursos')->cascadeOnDelete();
            $tabla->foreignId('inscripcion_id')->constrained('inscripciones')->cascadeOnDelete();
            $tabla->unsignedInteger('numero_sesion');
            $tabla->string('estado', 20)->default('presente');
            $tabla->string('metodo', 30)->default('manual');
            $tabla->unsignedInteger('minutos_presente')->nullable();
            $tabla->timestamp('hora_entrada')->nullable();
            $tabla->timestamp('hora_salida')->nullable();
            $tabla->unsignedInteger('minutos_asistidos')->default(0);
            $tabla->timestamp('registrado_en')->nullable();
            $tabla->foreignId('registrado_por')->nullable()->constrained('users')->nullOnDelete();
            $tabla->string('justificacion', 500)->nullable();
            $tabla->foreignId('justificado_por')->nullable()->constrained('users')->nullOnDelete();
            $tabla->timestamp('justificado_en')->nullable();
            $tabla->timestamps();

            $tabla->unique(['inscripcion_id', 'numero_sesion'], 'unico_registro_inscripcion_sesion');
        });

        Schema::create('marcas_asistencia', function (Blueprint $tabla): void {
            $tabla->id();
            $tabla->foreignId('curso_id')->constrained('cursos')->cascadeOnDelete();
            $tabla->foreignId('inscripcion_id')->constrained('inscripciones')->cascadeOnDelete();
            $tabla->unsignedInteger('numero_sesion');
            $tabla->string('tipo', 10);
            $tabla->string('origen', 20);
            $tabla->timestamp('marcado_en');
            $tabla->uuid('uuid_cliente')->nullable()->unique('unico_uuid_cliente_marca');
            $tabla->foreignId('registrado_por')->nullable()->constrained('users')->nullOnDelete();
            $tabla->timestamps();

            $tabla->unique(['inscripcion_id', 'numero_sesion', 'tipo'], 'unica_marca_inscripcion_sesion_tipo');
            $tabla->index(['curso_id', 'numero_sesion']);
        });

        Schema::create('escaneos_no_inscritos', function (Blueprint $tabla): void {
            $tabla->id();
            $tabla->foreignId('curso_id')->constrained('cursos')->cascadeOnDelete();
            $tabla->unsignedInteger('numero_sesion');
            $tabla->string('dni', 20);
            $tabla->string('tipo', 10);
            $tabla->string('motivo', 255);
            $tabla->timestamp('escaneado_en');
            $tabla->uuid('uuid_cliente')->nullable()->unique('unico_uuid_cliente_no_inscrito');
            $tabla->foreignId('registrado_por')->nullable()->constrained('users')->nullOnDelete();
            $tabla->timestamps();

            $tabla->index(['curso_id', 'numero_sesion']);
        });
    }

    /**
     * Elimina las tablas de asistencia y permanencia.
     */
    public function down(): void
    {
        Schema::dropIfExists('escaneos_no_inscritos');
        Schema::dropIfExists('marcas_asistencia');
        Schema::dropIfExists('registros_asistencia');
    }
};

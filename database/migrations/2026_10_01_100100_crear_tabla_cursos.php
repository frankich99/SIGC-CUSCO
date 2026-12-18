<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Crea la tabla principal de cursos y capacitaciones en español.
     */
    public function up(): void
    {
        Schema::create('cursos', function (Blueprint $tabla): void {
            $tabla->id();
            $tabla->string('codigo', 50)->unique();
            $tabla->string('codigo_pdp', 50)->nullable()->index();
            $tabla->unsignedSmallInteger('anio_pdp')->default(2026);
            $tabla->string('categoria_pdp', 100)->default('Desarrollo de Competencias');
            $tabla->string('modalidad', 30)->default('presencial');
            $tabla->string('tipo_curso', 30)->default('interno');
            $tabla->string('titulo', 255);
            $tabla->string('institucion', 150)->nullable();
            $tabla->text('descripcion')->nullable();
            $tabla->foreignId('docente_id')->nullable()->constrained('users')->nullOnDelete();
            $tabla->string('nombre_docente', 200)->nullable();
            $tabla->date('fecha_inicio');
            $tabla->date('fecha_fin');
            $tabla->unsignedInteger('horas');
            $tabla->unsignedInteger('total_sesiones')->default(4);
            $tabla->unsignedInteger('porcentaje_asistencia_minima')->default(75);
            $tabla->unsignedInteger('capacidad');
            $tabla->decimal('presupuesto_asignado', 10, 2)->default(0.00);
            $tabla->decimal('presupuesto_ejecutado', 10, 2)->default(0.00);
            $tabla->string('enlace_reunion_virtual', 500)->nullable();
            $tabla->string('estado', 20)->default('abierto');
            $tabla->timestamp('acta_cerrada_en')->nullable();
            $tabla->foreignId('acta_cerrada_por')->nullable()->constrained('users')->nullOnDelete();
            $tabla->timestamps();
        });
    }

    /**
     * Elimina la tabla de cursos.
     */
    public function down(): void
    {
        Schema::dropIfExists('cursos');
    }
};

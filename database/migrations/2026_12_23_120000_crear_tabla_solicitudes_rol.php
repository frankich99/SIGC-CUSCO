<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitudes_rol', function (Blueprint $tabla): void {
            $tabla->id();
            $tabla->foreignId('usuario_id')->constrained('users')->cascadeOnDelete();
            $tabla->string('rol_actual', 20);
            $tabla->string('rol_solicitado', 20);
            $tabla->text('motivo');
            $tabla->string('referencia', 180)->nullable();
            $tabla->string('estado', 20)->default('pendiente')->index();
            $tabla->foreignId('revisado_por')->nullable()->constrained('users')->nullOnDelete();
            $tabla->text('observacion_revision')->nullable();
            $tabla->timestamp('revisado_en')->nullable();
            $tabla->timestamps();

            $tabla->index(['usuario_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes_rol');
    }
};

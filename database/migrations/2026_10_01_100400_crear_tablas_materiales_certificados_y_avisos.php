<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Crea las tablas de materiales didácticos, configuración visual de certificados, avisos y notificaciones.
     */
    public function up(): void
    {
        Schema::create('materiales_curso', function (Blueprint $tabla): void {
            $tabla->id();
            $tabla->foreignId('curso_id')->constrained('cursos')->cascadeOnDelete();
            $tabla->string('titulo', 150);
            $tabla->string('tipo', 40)->default('documento');
            $tabla->text('enlace');
            $tabla->text('descripcion')->nullable();
            $tabla->timestamps();
        });

        Schema::create('configuraciones_certificado', function (Blueprint $tabla): void {
            $tabla->id();
            $tabla->foreignId('curso_id')->unique()->constrained('cursos')->cascadeOnDelete();

            $tabla->string('etiqueta_documento', 60)->default('CERTIFICADO');
            $tabla->string('texto_subtitulo', 255)->nullable();
            $tabla->string('encabezado_institucion', 255)->nullable();
            $tabla->string('subencabezado_institucion', 255)->nullable();
            $tabla->text('texto_cuerpo')->nullable();
            $tabla->string('texto_mencion', 255)->nullable();
            $tabla->string('ciudad_emision', 120)->default('Cusco');
            $tabla->date('fecha_emision_manual')->nullable();
            $tabla->string('nota_pie', 255)->nullable();

            $tabla->string('nombre_firmante_docente', 255)->nullable();
            $tabla->string('cargo_firmante_docente', 255)->nullable();
            $tabla->string('nombre_firmante_director', 255)->nullable();
            $tabla->string('cargo_firmante_director', 255)->nullable();

            $tabla->string('color_primario', 20)->default('#1a6b8a');
            $tabla->string('color_acento', 20)->default('#c99c2e');
            $tabla->string('estilo_borde', 30)->default('clasico');
            $tabla->string('clave_tema_origen', 50)->nullable();

            $tabla->string('ruta_logo', 500)->nullable();
            $tabla->string('ruta_fondo', 500)->nullable();
            $tabla->string('ruta_firma_docente', 500)->nullable();
            $tabla->string('ruta_firma_director', 500)->nullable();

            $tabla->boolean('mostrar_logo_institucion')->default(true);
            $tabla->boolean('mostrar_marca_agua')->default(true);
            $tabla->boolean('mostrar_sello_oro')->default(true);
            $tabla->boolean('mostrar_dni_alumno')->default(true);
            $tabla->boolean('mostrar_horas')->default(true);
            $tabla->boolean('mostrar_fechas')->default(true);
            $tabla->boolean('mostrar_nota')->default(true);
            $tabla->boolean('mostrar_asistencia')->default(true);
            $tabla->boolean('mostrar_modulos')->default(true);
            $tabla->boolean('mostrar_qr')->default(true);
            $tabla->boolean('mostrar_hash')->default(true);
            $tabla->boolean('mostrar_firma_docente')->default(true);
            $tabla->boolean('mostrar_firma_director')->default(true);
            $tabla->boolean('mostrar_sellos')->default(true);

            $tabla->json('modulos_personalizados')->nullable();
            $tabla->timestamps();
        });

        Schema::create('avisos_curso', function (Blueprint $tabla): void {
            $tabla->id();
            $tabla->foreignId('curso_id')->constrained('cursos')->cascadeOnDelete();
            $tabla->foreignId('enviado_por')->nullable()->constrained('users')->nullOnDelete();
            $tabla->string('tipo', 40);
            $tabla->string('titulo', 180);
            $tabla->text('mensaje');
            $tabla->unsignedInteger('cantidad_destinatarios')->default(0);
            $tabla->timestamp('enviado_en');
            $tabla->timestamps();

            $tabla->index(['curso_id', 'enviado_en']);
        });

        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $tabla): void {
                $tabla->uuid('id')->primary();
                $tabla->string('type');
                $tabla->morphs('notifiable');
                $tabla->text('data');
                $tabla->timestamp('read_at')->nullable();
                $tabla->timestamps();
            });
        }
    }

    /**
     * Elimina las tablas de materiales, configuración de certificados y avisos.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('avisos_curso');
        Schema::dropIfExists('configuraciones_certificado');
        Schema::dropIfExists('materiales_curso');
    }
};

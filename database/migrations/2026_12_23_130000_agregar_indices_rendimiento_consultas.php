<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agrega índices compuestos y de filtrado para optimizar consultas frecuentes del sistema.
     */
    public function up(): void
    {
        Schema::table('cursos', function (Blueprint $tabla): void {
            $tabla->index(['estado', 'id'], 'cursos_estado_id_idx');
            $tabla->index(['fecha_inicio', 'fecha_fin'], 'cursos_fechas_idx');
        });

        Schema::table('inscripciones', function (Blueprint $tabla): void {
            $tabla->index(['curso_id', 'estado'], 'inscripciones_curso_estado_idx');
            $tabla->index(['usuario_id', 'estado'], 'inscripciones_usuario_estado_idx');
        });

        Schema::table('registros_asistencia', function (Blueprint $tabla): void {
            $tabla->index(['inscripcion_id', 'estado'], 'reg_asistencia_inscripcion_estado_idx');
            $tabla->index(['curso_id', 'estado'], 'reg_asistencia_curso_estado_idx');
        });

        Schema::table('users', function (Blueprint $tabla): void {
            $tabla->index(['rol'], 'users_rol_idx');
        });

        if (Schema::hasTable('notifications')) {
            Schema::table('notifications', function (Blueprint $tabla): void {
                $tabla->index(['notifiable_type', 'notifiable_id', 'read_at'], 'notifications_notifiable_read_idx');
            });
        }
    }

    /**
     * Elimina los índices compuestos y de filtrado agregados para rendimiento.
     */
    public function down(): void
    {
        if (Schema::hasTable('notifications')) {
            Schema::table('notifications', function (Blueprint $tabla): void {
                $tabla->dropIndex('notifications_notifiable_read_idx');
            });
        }

        Schema::table('users', function (Blueprint $tabla): void {
            $tabla->dropIndex('users_rol_idx');
        });

        Schema::table('registros_asistencia', function (Blueprint $tabla): void {
            $tabla->dropIndex('reg_asistencia_curso_estado_idx');
            $tabla->dropIndex('reg_asistencia_inscripcion_estado_idx');
        });

        Schema::table('inscripciones', function (Blueprint $tabla): void {
            $tabla->dropIndex('inscripciones_usuario_estado_idx');
            $tabla->dropIndex('inscripciones_curso_estado_idx');
        });

        Schema::table('cursos', function (Blueprint $tabla): void {
            $tabla->dropIndex('cursos_fechas_idx');
            $tabla->dropIndex('cursos_estado_id_idx');
        });
    }
};

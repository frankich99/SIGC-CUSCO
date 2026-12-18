<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agrega campos institucionales y de rol al modelo de usuarios autenticado por Fortify.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $tabla): void {
            $tabla->string('dni', 8)->nullable()->unique()->after('id');
            $tabla->string('paterno', 100)->nullable()->after('name');
            $tabla->string('materno', 100)->nullable()->after('paterno');
            $tabla->string('rol', 20)->default('participante')->after('email');
            $tabla->string('unidad_organica', 100)->nullable()->index()->after('rol');
            $tabla->string('cargo', 120)->nullable()->after('unidad_organica');
            $tabla->string('regimen_laboral', 50)->nullable()->after('cargo');
            $tabla->string('telefono', 20)->nullable()->after('regimen_laboral');
        });
    }

    /**
     * Revierte los campos institucionales de la tabla de usuarios.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $tabla): void {
            $tabla->dropColumn([
                'dni',
                'paterno',
                'materno',
                'rol',
                'unidad_organica',
                'cargo',
                'regimen_laboral',
                'telefono',
            ]);
        });
    }
};

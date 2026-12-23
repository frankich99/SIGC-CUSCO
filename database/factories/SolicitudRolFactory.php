<?php

namespace Database\Factories;

use App\Enums\RolUsuario;
use App\Models\SolicitudRol;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SolicitudRol>
 */
class SolicitudRolFactory extends Factory
{
    protected $model = SolicitudRol::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'usuario_id' => Usuario::factory(),
            'rol_actual' => RolUsuario::Participante->value,
            'rol_solicitado' => RolUsuario::Docente->value,
            'motivo' => 'Solicito habilitar permisos de instructor para dictar las capacitaciones programadas por mi gerencia.',
            'referencia' => 'OTI - Especialista en Sistemas',
            'estado' => SolicitudRol::ESTADO_PENDIENTE,
        ];
    }
}

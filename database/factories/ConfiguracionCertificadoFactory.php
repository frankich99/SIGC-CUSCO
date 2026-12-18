<?php

namespace Database\Factories;

use App\Models\ConfiguracionCertificado;
use App\Models\Curso;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ConfiguracionCertificado>
 */
class ConfiguracionCertificadoFactory extends Factory
{
    protected $model = ConfiguracionCertificado::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'curso_id' => Curso::factory(),
            'etiqueta_documento' => 'CERTIFICADO',
            'ciudad_emision' => 'Cusco',
            'color_primario' => '#1a6b8a',
            'color_acento' => '#c99c2e',
            'estilo_borde' => 'clasico',
            'mostrar_logo_institucion' => true,
            'mostrar_marca_agua' => true,
            'mostrar_sello_oro' => true,
            'mostrar_dni_alumno' => true,
            'mostrar_horas' => true,
            'mostrar_fechas' => true,
            'mostrar_nota' => true,
            'mostrar_asistencia' => true,
            'mostrar_modulos' => true,
            'mostrar_qr' => true,
            'mostrar_hash' => true,
            'mostrar_firma_docente' => true,
            'mostrar_firma_director' => true,
            'mostrar_sellos' => true,
        ];
    }
}

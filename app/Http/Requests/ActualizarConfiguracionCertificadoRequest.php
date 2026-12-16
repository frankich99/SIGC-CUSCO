<?php

namespace App\Http\Requests;

use App\Models\Curso;
use App\Services\ServicioConfiguracionCertificado;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ActualizarConfiguracionCertificadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $curso = $this->route('curso');

        return $curso instanceof Curso && Gate::allows('gestionarAcademico', $curso);
    }

    protected function prepareForValidation(): void
    {
        $camposBooleanos = array_merge(
            ServicioConfiguracionCertificado::CAMPOS_VISIBILIDAD,
            [
                'limpiar_imagen_logo',
                'limpiar_imagen_fondo',
                'limpiar_imagen_firma_docente',
                'limpiar_imagen_firma_director',
            ],
        );

        $normalizados = [];

        foreach ($camposBooleanos as $campo) {
            if ($this->has($campo)) {
                $normalizados[$campo] = filter_var($this->input($campo), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? false;
            }
        }

        if ($this->has('modulos_personalizados') && is_string($this->input('modulos_personalizados'))) {
            $decodificado = json_decode((string) $this->input('modulos_personalizados'), true);
            if (is_array($decodificado)) {
                $normalizados['modulos_personalizados'] = $decodificado;
            }
        }

        if ($normalizados !== []) {
            $this->merge($normalizados);
        }
    }

    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'etiqueta_documento' => ['required', 'string', 'max:60'],
            'texto_subtitulo' => ['nullable', 'string', 'max:255'],
            'encabezado_institucion' => ['nullable', 'string', 'max:255'],
            'subencabezado_institucion' => ['nullable', 'string', 'max:255'],
            'texto_cuerpo' => ['nullable', 'string', 'max:1500'],
            'texto_mencion' => ['nullable', 'string', 'max:255'],
            'ciudad_emision' => ['required', 'string', 'max:120'],
            'fecha_emision_manual' => ['nullable', 'date'],
            'nota_pie' => ['nullable', 'string', 'max:255'],
            'nombre_firmante_docente' => ['nullable', 'string', 'max:255'],
            'cargo_firmante_docente' => ['nullable', 'string', 'max:255'],
            'nombre_firmante_director' => ['nullable', 'string', 'max:255'],
            'cargo_firmante_director' => ['nullable', 'string', 'max:255'],
            'color_primario' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'color_acento' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'estilo_borde' => ['required', 'string', 'in:clasico,moderno,minimal,diplomado,corporativo,vanguardia'],
            'clave_tema_origen' => ['nullable', 'string', 'max:50'],

            'imagen_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'imagen_fondo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'imagen_firma_docente' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'imagen_firma_director' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],

            'limpiar_imagen_logo' => ['sometimes', 'boolean'],
            'limpiar_imagen_fondo' => ['sometimes', 'boolean'],
            'limpiar_imagen_firma_docente' => ['sometimes', 'boolean'],
            'limpiar_imagen_firma_director' => ['sometimes', 'boolean'],

            'mostrar_logo_institucion' => ['required', 'boolean'],
            'mostrar_marca_agua' => ['required', 'boolean'],
            'mostrar_sello_oro' => ['required', 'boolean'],
            'mostrar_dni_alumno' => ['required', 'boolean'],
            'mostrar_horas' => ['required', 'boolean'],
            'mostrar_fechas' => ['required', 'boolean'],
            'mostrar_nota' => ['required', 'boolean'],
            'mostrar_asistencia' => ['required', 'boolean'],
            'mostrar_modulos' => ['required', 'boolean'],
            'mostrar_qr' => ['required', 'boolean'],
            'mostrar_hash' => ['required', 'boolean'],
            'mostrar_firma_docente' => ['required', 'boolean'],
            'mostrar_firma_director' => ['required', 'boolean'],
            'mostrar_sellos' => ['required', 'boolean'],

            'modulos_personalizados' => ['nullable', 'array', 'max:20'],
            'modulos_personalizados.*.numero' => ['required', 'string', 'max:40'],
            'modulos_personalizados.*.titulo' => ['required', 'string', 'max:200'],
            'modulos_personalizados.*.horas' => ['required', 'string', 'max:40'],
            'modulos_personalizados.*.temas' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'etiqueta_documento.required' => 'La etiqueta principal del documento es obligatoria.',
            'ciudad_emision.required' => 'La ciudad de emisión es obligatoria.',
            'color_primario.regex' => 'El color principal debe estar en formato hexadecimal válido (#RRGGBB).',
            'color_acento.regex' => 'El color de acento debe estar en formato hexadecimal válido (#RRGGBB).',
            'imagen_logo.image' => 'El escudo/logo debe ser una imagen válida (PNG, JPG o WEBP).',
            'imagen_fondo.image' => 'La imagen de fondo debe ser una imagen válida (PNG, JPG o WEBP).',
            'imagen_firma_docente.image' => 'La firma del docente debe ser una imagen válida (PNG, JPG o WEBP).',
            'imagen_firma_director.image' => 'La firma institucional debe ser una imagen válida (PNG, JPG o WEBP).',
        ];
    }
}

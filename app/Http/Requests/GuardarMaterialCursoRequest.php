<?php

namespace App\Http\Requests;

use App\Models\Curso;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class GuardarMaterialCursoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $curso = $this->route('curso');

        return $curso instanceof Curso && Gate::allows('gestionarAcademico', $curso);
    }

    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'titulo' => ['required', 'string', 'max:150'],
            'tipo' => ['required', 'string', 'in:documento,video,diapositiva,enlace'],
            'enlace' => ['required', 'url:http,https', 'max:1000'],
            'descripcion' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'titulo.required' => 'El título del material es obligatorio.',
            'tipo.required' => 'Debe seleccionar el tipo de recurso.',
            'enlace.required' => 'El enlace o URL del recurso es obligatorio.',
            'enlace.url' => 'El enlace debe ser una URL válida que inicie con http:// o https://.',
        ];
    }
}

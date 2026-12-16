<?php

namespace App\Http\Requests;

use App\Models\AvisoCurso;
use App\Models\Curso;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class GuardarAvisoCursoRequest extends FormRequest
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
        $tiposValidos = implode(',', [
            AvisoCurso::TIPO_RECORDATORIO,
            AvisoCurso::TIPO_HORARIO,
            AvisoCurso::TIPO_MODIFICACION,
            AvisoCurso::TIPO_AVISO,
        ]);

        return [
            'tipo' => ['required', 'string', "in:{$tiposValidos}"],
            'titulo' => ['required', 'string', 'max:180'],
            'mensaje' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tipo.required' => 'Seleccione el tipo de aviso o recordatorio.',
            'tipo.in' => 'El tipo de comunicado seleccionado no es válido.',
            'titulo.required' => 'El asunto del comunicado es obligatorio.',
            'titulo.max' => 'El asunto no puede exceder los 180 caracteres.',
            'mensaje.required' => 'El mensaje del recordatorio o aviso es obligatorio.',
            'mensaje.max' => 'El mensaje no puede exceder los 2000 caracteres.',
        ];
    }
}

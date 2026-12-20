<?php

namespace App\Http\Requests;

use App\Enums\EstadoInscripcion;
use App\Models\Inscripcion;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ActualizarInscripcionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $inscripcion = $this->route('inscripcion');

        return $inscripcion instanceof Inscripcion && Gate::allows('gestionar', $inscripcion);
    }

    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'estado' => [
                'required',
                'string',
                Rule::enum(EstadoInscripcion::class),
            ],
            'nota_final' => ['nullable', 'numeric', 'min:0', 'max:20'],
            'correo' => ['sometimes', 'required', 'email', 'max:255'],
            'telefono' => ['nullable', 'string', 'regex:/^9[0-9]{8}$/'],
            'unidad_organica' => ['nullable', 'string', 'max:100'],
            'cargo' => ['nullable', 'string', 'max:120'],
            'regimen_laboral' => ['nullable', 'string', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'telefono.regex' => 'El número de celular debe contener exactamente 9 dígitos e iniciar con 9.',
        ];
    }
}

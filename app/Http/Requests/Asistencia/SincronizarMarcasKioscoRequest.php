<?php

namespace App\Http\Requests\Asistencia;

use App\Models\Curso;
use App\Models\MarcaAsistencia;
use App\Services\ServicioPermanenciaAsistencia;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SincronizarMarcasKioscoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $curso = $this->route('curso');

        return $curso instanceof Curso && Gate::allows('gestionarAsistencia', $curso);
    }

    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'marcas' => ['required', 'array', 'min:1', 'max:'.ServicioPermanenciaAsistencia::MAXIMO_LOTE_SINCRONIZACION],
            'marcas.*.uuid_cliente' => ['required', 'uuid', 'distinct'],
            'marcas.*.identificador' => ['required', 'string', 'max:50'],
            'marcas.*.tipo' => ['required', Rule::in([MarcaAsistencia::TIPO_ENTRADA, MarcaAsistencia::TIPO_SALIDA])],
            'marcas.*.origen' => ['nullable', Rule::in([MarcaAsistencia::ORIGEN_LECTOR_DNI, MarcaAsistencia::ORIGEN_MANUAL])],
            'marcas.*.capturado_en' => ['required', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'marcas.max' => 'Envíe como máximo '.ServicioPermanenciaAsistencia::MAXIMO_LOTE_SINCRONIZACION.' marcaciones por lote.',
            'marcas.*.uuid_cliente.distinct' => 'El lote contiene marcaciones repetidas.',
        ];
    }
}

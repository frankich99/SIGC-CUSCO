<?php

namespace App\Http\Requests;

use App\Concerns\ReglasValidacionCurso;
use App\Models\Usuario;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class GuardarCursoRequest extends FormRequest
{
    use ReglasValidacionCurso;

    public function authorize(): bool
    {
        $usuario = $this->user();

        return $usuario instanceof Usuario && ($usuario->esAdmin() || $usuario->esDocente());
    }

    protected function prepareForValidation(): void
    {
        $usuario = $this->user();
        if ($usuario instanceof Usuario && $usuario->esDocente() && ! $usuario->esAdmin()) {
            $this->merge(['docente_id' => $usuario->id]);
        }

        $this->completarNombreDocenteDesdeId();
        $this->aplicarValorPorDefectoAnioPdp();
        $this->aplicarValoresPorDefectoColumnasNoNulas();

        if (! $this->has('total_sesiones') || is_null($this->input('total_sesiones'))) {
            $this->merge(['total_sesiones' => 4]);
        }

        if (! $this->has('porcentaje_asistencia_minima') || is_null($this->input('porcentaje_asistencia_minima'))) {
            $this->merge(['porcentaje_asistencia_minima' => 75]);
        }
    }

    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return $this->reglasCursoCompartidas();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->mensajesCursoCompartidos();
    }

    public function withValidator(Validator $validador): void
    {
        $validador->after(function (Validator $validador): void {
            $this->validarSinConflictoHorarioDocente($validador);
        });
    }
}

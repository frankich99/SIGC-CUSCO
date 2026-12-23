<?php

namespace App\Http\Requests;

use App\Concerns\ReglasValidacionCurso;
use App\Enums\EstadoCurso;
use App\Models\Curso;
use App\Models\Usuario;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ActualizarCursoRequest extends FormRequest
{
    use ReglasValidacionCurso;

    public function authorize(): bool
    {
        $usuario = $this->user();
        if (! $usuario instanceof Usuario) {
            return false;
        }

        if ($usuario->esAdmin()) {
            return true;
        }

        $curso = $this->route('curso');

        return $usuario->esDocente() && $curso instanceof Curso && $curso->docente_id === $usuario->id;
    }

    protected function prepareForValidation(): void
    {
        $usuario = $this->user();
        $curso = $this->route('curso');
        $cursoInstancia = $curso instanceof Curso ? $curso : null;
        $puedeCambiarDocente = $usuario instanceof Usuario && $usuario->esAdmin();

        if (! $puedeCambiarDocente && $cursoInstancia instanceof Curso && ! $this->exists('docente_id')) {
            $this->merge(['docente_id' => $cursoInstancia->docente_id]);
        }

        if ($puedeCambiarDocente || ($cursoInstancia instanceof Curso && (int) $this->input('docente_id') === (int) $cursoInstancia->docente_id)) {
            $this->completarNombreDocenteDesdeId();
        }

        $this->aplicarValorPorDefectoAnioPdp($cursoInstancia?->anio_pdp);
        $this->aplicarValoresPorDefectoColumnasNoNulas($cursoInstancia);

        if (! $this->has('total_sesiones') || is_null($this->input('total_sesiones'))) {
            $this->merge(['total_sesiones' => $cursoInstancia ? $cursoInstancia->total_sesiones : 4]);
        }

        if (! $this->has('porcentaje_asistencia_minima') || is_null($this->input('porcentaje_asistencia_minima'))) {
            $this->merge(['porcentaje_asistencia_minima' => $cursoInstancia ? $cursoInstancia->porcentaje_asistencia_minima : 75]);
        }
    }

    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        $curso = $this->route('curso');

        return $this->reglasCursoCompartidas($curso instanceof Curso ? $curso->id : null);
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
            $curso = $this->route('curso');
            $cursoInstancia = $curso instanceof Curso ? $curso : null;

            if ($cursoInstancia && $cursoInstancia->actaEstaCerrada()) {
                if ($this->has('codigo') && trim((string) $this->input('codigo')) !== trim((string) $cursoInstancia->codigo)) {
                    $validador->errors()->add('codigo', 'No se puede modificar el código de una capacitación con acta cerrada porque invalidaría los certificados firmados.');
                }

                if ($this->has('horas') && (int) $this->input('horas') !== (int) $cursoInstancia->horas) {
                    $validador->errors()->add('horas', 'No se pueden modificar las horas académicas de una capacitación con acta cerrada porque invalidaría los certificados firmados.');
                }

                if ($this->has('total_sesiones') && (int) $this->input('total_sesiones') !== (int) $cursoInstancia->total_sesiones) {
                    $validador->errors()->add('total_sesiones', 'No se puede modificar el número de sesiones porque el acta oficial ya está cerrada.');
                }

                if ($this->has('porcentaje_asistencia_minima') && (float) $this->input('porcentaje_asistencia_minima') !== (float) $cursoInstancia->porcentaje_asistencia_minima) {
                    $validador->errors()->add('porcentaje_asistencia_minima', 'No se puede modificar el porcentaje mínimo de asistencia porque el acta oficial ya está cerrada.');
                }

                $valorEstado = $this->input('estado');
                if ($valorEstado && $valorEstado !== EstadoCurso::Concluido->value) {
                    $validador->errors()->add('estado', 'No se puede cambiar el estado de un curso con acta cerrada. Debe reabrir el acta previamente.');
                }
            }

            $usuario = $this->user();
            if ($usuario instanceof Usuario && ! $usuario->esAdmin() && $cursoInstancia instanceof Curso && $this->exists('docente_id')) {
                $valorEnviado = $this->input('docente_id');
                if ($valorEnviado === null || $valorEnviado === '' || ! is_numeric($valorEnviado) || (int) $valorEnviado !== (int) $cursoInstancia->docente_id) {
                    $validador->errors()->add('docente_id', 'Solo un administrador puede reasignar o quitar el docente responsable de la capacitación.');
                }
            }

            $this->validarSinConflictoHorarioDocente($validador, $cursoInstancia?->id);
        });
    }
}

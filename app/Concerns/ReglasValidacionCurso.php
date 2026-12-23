<?php

namespace App\Concerns;

use App\Enums\EstadoCurso;
use App\Models\Curso;
use App\Models\Usuario;
use App\Services\ServicioHorarioCurso;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

trait ReglasValidacionCurso
{
    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    protected function reglasCursoCompartidas(?int $ignorarCursoId = null): array
    {
        $reglaCodigo = $ignorarCursoId === null
            ? 'unique:cursos,codigo'
            : Rule::unique('cursos', 'codigo')->ignore($ignorarCursoId);

        return [
            'codigo' => ['nullable', 'string', 'max:50', $reglaCodigo],
            'codigo_pdp' => ['nullable', 'string', 'max:50'],
            'anio_pdp' => ['nullable', 'integer', 'min:2020', 'max:2050'],
            'categoria_pdp' => ['nullable', 'string', 'max:100'],
            'modalidad' => ['nullable', 'string', 'in:presencial,virtual,hibrido'],
            'tipo_curso' => ['nullable', 'string', 'in:interno,externo'],
            'presupuesto_asignado' => ['nullable', 'numeric', 'min:0'],
            'presupuesto_ejecutado' => ['nullable', 'numeric', 'min:0'],
            'enlace_reunion_virtual' => ['nullable', 'url:http,https', 'max:500'],
            'titulo' => ['required', 'string', 'max:255'],
            'institucion' => ['nullable', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string'],
            'docente_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->whereIn('rol', ['superadmin', 'admin', 'docente']),
            ],
            'nombre_docente' => ['required', 'string', 'max:200'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'horas' => ['required', 'integer', 'min:1'],
            'total_sesiones' => ['required', 'integer', 'min:1', 'max:200'],
            'porcentaje_asistencia_minima' => ['required', 'numeric', 'min:0', 'max:100'],
            'capacidad' => ['required', 'integer', 'min:1'],
            'estado' => ['required', Rule::enum(EstadoCurso::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function mensajesCursoCompartidos(): array
    {
        return [
            'titulo.required' => 'El título de la capacitación es obligatorio.',
            'docente_id.integer' => 'El identificador del docente seleccionado no es válido.',
            'docente_id.exists' => 'El docente seleccionado no existe en el sistema.',
            'nombre_docente.required' => 'Debe ingresar el nombre del ponente o docente responsable.',
            'enlace_reunion_virtual.url' => 'El enlace a la sala virtual debe comenzar con http:// o https://.',
            'fecha_inicio.required' => 'La fecha de inicio es obligatoria.',
            'fecha_fin.required' => 'La fecha de fin es obligatoria.',
            'fecha_fin.after_or_equal' => 'La fecha de fin no puede ser anterior a la fecha de inicio.',
            'horas.required' => 'Las horas académicas son obligatorias.',
            'horas.min' => 'Las horas académicas deben ser mayores a 0.',
            'total_sesiones.required' => 'El número de sesiones es obligatorio.',
            'total_sesiones.min' => 'Debe haber al menos 1 sesión programada.',
            'porcentaje_asistencia_minima.required' => 'El porcentaje mínimo de asistencia es obligatorio.',
            'porcentaje_asistencia_minima.min' => 'El porcentaje de asistencia no puede ser menor a 0.',
            'porcentaje_asistencia_minima.max' => 'El porcentaje de asistencia no puede superar el 100%.',
            'capacidad.required' => 'El límite de vacantes es obligatorio.',
            'capacidad.min' => 'El límite de vacantes debe ser mayor a 0.',
            'estado.required' => 'El estado del curso es obligatorio.',
        ];
    }

    protected function aplicarValorPorDefectoAnioPdp(?int $valorActual = null): void
    {
        if (! $this->has('anio_pdp') || $this->input('anio_pdp') === null || $this->input('anio_pdp') === '') {
            $this->merge([
                'anio_pdp' => $valorActual ?: now()->year,
            ]);
        }
    }

    protected function aplicarValoresPorDefectoColumnasNoNulas(?Curso $cursoActual = null): void
    {
        $valoresPorDefecto = [
            'categoria_pdp' => $cursoActual?->categoria_pdp ?: 'Desarrollo de Competencias',
            'modalidad' => $cursoActual?->modalidad ?: 'presencial',
            'tipo_curso' => $cursoActual?->tipo_curso ?: 'interno',
            'presupuesto_asignado' => $cursoActual !== null ? $cursoActual->presupuesto_asignado : 0,
            'presupuesto_ejecutado' => $cursoActual !== null ? $cursoActual->presupuesto_ejecutado : 0,
        ];

        $fusiones = [];
        foreach ($valoresPorDefecto as $campo => $porDefecto) {
            $valor = $this->input($campo);
            if (! $this->has($campo) || $valor === null || (is_string($valor) && trim($valor) === '')) {
                $fusiones[$campo] = $porDefecto;
            }
        }

        if ($fusiones !== []) {
            $this->merge($fusiones);
        }
    }

    protected function completarNombreDocenteDesdeId(): void
    {
        if (empty($this->nombre_docente) && is_numeric($this->docente_id)) {
            $usuario = Usuario::find((int) $this->docente_id);
            if ($usuario instanceof Usuario) {
                $this->merge([
                    'nombre_docente' => $usuario->nombre_completo,
                ]);
            }
        }
    }

    protected function validarSinConflictoHorarioDocente(Validator $validador, ?int $ignorarCursoId = null): void
    {
        if (! $validador->errors()->isEmpty() || ! is_numeric($this->input('docente_id'))) {
            return;
        }

        $candidato = new Curso([
            'docente_id' => (int) $this->input('docente_id'),
            'modalidad' => $this->input('modalidad') ?: 'presencial',
            'estado' => $this->input('estado'),
            'fecha_inicio' => $this->input('fecha_inicio'),
            'fecha_fin' => $this->input('fecha_fin'),
            'horas' => (int) $this->input('horas'),
            'total_sesiones' => (int) ($this->input('total_sesiones') ?: 4),
            'enlace_reunion_virtual' => $this->input('enlace_reunion_virtual'),
        ]);

        $conflicto = app(ServicioHorarioCurso::class)->buscarConflictoDocente($candidato, $ignorarCursoId);
        if ($conflicto !== null) {
            $validador->errors()->add(
                'docente_id',
                "El docente seleccionado ya tiene cruce de horario con la capacitación {$conflicto->codigo} ({$conflicto->titulo}).",
            );
        }
    }
}

<?php

namespace App\Http\Requests;

use App\Enums\RolUsuario;
use App\Models\Usuario;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ActualizarRolUsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        $usuarioObjetivo = $this->route('usuario');

        return $usuarioObjetivo instanceof Usuario && Gate::allows('actualizarRol', $usuarioObjetivo);
    }

    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        $actor = $this->user();
        $rolesPermitidos = $actor instanceof Usuario && $actor->esSuperAdmin()
            ? array_map(static fn (RolUsuario $rol): string => $rol->value, RolUsuario::cases())
            : [RolUsuario::Docente->value, RolUsuario::Participante->value];

        return [
            'rol' => [
                'required',
                'string',
                Rule::in($rolesPermitidos),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rol.required' => 'Debe seleccionar un rol válido.',
            'rol.in' => 'No tienes permisos para asignar el rol seleccionado o no es válido.',
        ];
    }
}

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
        return [
            'rol' => [
                'required',
                'string',
                Rule::in(array_map(static fn (RolUsuario $rol): string => $rol->value, RolUsuario::cases())),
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
            'rol.in' => 'El rol seleccionado no es válido en el sistema.',
        ];
    }
}

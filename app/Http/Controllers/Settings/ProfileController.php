<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Models\Usuario;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function edit(Request $solicitud): Response
    {
        return Inertia::render('settings/Profile', [
            'mustVerifyEmail' => $solicitud->user() instanceof MustVerifyEmail,
            'status' => $solicitud->session()->get('status'),
        ]);
    }

    public function update(ProfileUpdateRequest $solicitud): RedirectResponse
    {
        /** @var Usuario $usuario */
        $usuario = $solicitud->user();
        $datosValidados = $solicitud->validated();

        if (
            array_key_exists('dni', $datosValidados)
            && ! empty($usuario->dni)
            && $datosValidados['dni'] !== $usuario->dni
            && $usuario->inscripciones()->exists()
        ) {
            throw ValidationException::withMessages([
                'dni' => 'No puedes cambiar tu DNI porque ya tienes inscripciones académicas vinculadas. Solicita el cambio a Administración.',
            ]);
        }

        $usuario->fill($datosValidados);

        $correoCambio = $usuario->isDirty('email');

        if ($correoCambio) {
            $usuario->email_verified_at = null;
        }

        $usuario->save();
        $usuario->vincularInscripcionesPorDni();

        if ($correoCambio) {
            $usuario->sendEmailVerificationNotification();

            return to_route('profile.edit')->with(
                'warning',
                'Perfil actualizado. Hemos enviado un enlace de verificación a tu nuevo correo electrónico.',
            );
        }

        return to_route('profile.edit')->with('success', 'Perfil actualizado correctamente.');
    }

    public function destroy(ProfileDeleteRequest $solicitud): RedirectResponse
    {
        /** @var Usuario $usuario */
        $usuario = $solicitud->user();

        $usuarioId = $usuario->id;

        $puedeEliminar = DB::transaction(function () use ($usuario, $usuarioId): bool {
            if ($usuario->esAdmin()) {
                $totalAdmins = Usuario::query()
                    ->where('rol', 'admin')
                    ->lockForUpdate()
                    ->count();

                if ($totalAdmins <= 1) {
                    return false;
                }
            }

            $usuario->delete();

            DB::table((string) config('session.table', 'sessions'))
                ->where('user_id', $usuarioId)
                ->delete();

            return true;
        });

        if (! $puedeEliminar) {
            throw ValidationException::withMessages([
                'password' => 'No puedes eliminar la única cuenta administradora del sistema. Asigna otro administrador primero.',
            ]);
        }

        // Evita Auth::logout() tras delete(): cycleRememberToken() ejecuta $user->save() con exists=false y reinserta la fila.
        Auth::logoutCurrentDevice();

        $solicitud->session()->invalidate();
        $solicitud->session()->regenerateToken();

        return redirect('/');
    }
}

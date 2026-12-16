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
        $usuario->fill($solicitud->validated());

        if ($usuario->isDirty('email')) {
            $usuario->email_verified_at = null;
        }

        $usuario->save();
        $usuario->vincularInscripcionesPorDni();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Perfil actualizado correctamente.']);

        return to_route('profile.edit');
    }

    public function destroy(ProfileDeleteRequest $solicitud): RedirectResponse
    {
        /** @var Usuario $usuario */
        $usuario = $solicitud->user();

        Auth::logout();

        $usuario->delete();

        $solicitud->session()->invalidate();
        $solicitud->session()->regenerateToken();

        return redirect('/');
    }
}

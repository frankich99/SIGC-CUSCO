<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Determina si el usuario puede listar el directorio de usuarios y matriz RBAC.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determina si el usuario puede cambiar roles institucionales.
     */
    public function updateRole(User $user, User $targetUser): bool
    {
        return $user->isAdmin();
    }
}

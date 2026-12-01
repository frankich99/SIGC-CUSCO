<?php

namespace App\Policies;

use App\Models\Enrollment;
use App\Models\User;

class EnrollmentPolicy
{
    /**
     * Determina si el usuario puede gestionar la matrícula (admin o docente del curso).
     */
    public function manage(User $user, Enrollment $enrollment): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isDocente() && $enrollment->course->instructor_id === $user->id;
    }

    /**
     * Determina si el usuario puede consultar la credencial QR de la matrícula.
     */
    public function viewCredential(User $user, Enrollment $enrollment): bool
    {
        if ($enrollment->user_id !== null && (int) $enrollment->user_id === (int) $user->id) {
            return true;
        }

        return $this->manage($user, $enrollment);
    }

    /**
     * Determina si el usuario puede retirar la matrícula.
     */
    public function delete(User $user, Enrollment $enrollment): bool
    {
        return $this->manage($user, $enrollment);
    }
}

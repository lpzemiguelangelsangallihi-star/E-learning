<?php

namespace App\Policies;

use App\Models\IntentoExamen;
use App\Models\User;

class IntentoExamenPolicy
{
    public function own(User $user, IntentoExamen $intento): bool
    {
        return (int) $intento->estudiante_id === (int) $user->id;
    }

    public function review(User $user, IntentoExamen $intento): bool
    {
        $curso = $intento->examen?->leccion?->modulo?->curso;

        return $user->rol?->nombre === 'profesor'
            && $curso !== null
            && (int) $curso->profesor_id === (int) $user->id;
    }
}

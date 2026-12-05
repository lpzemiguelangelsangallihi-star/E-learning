<?php

namespace App\Services;

use App\Models\Calificacion;
use App\Models\Curso;
use App\Models\Examen;
use App\Models\Tarea;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UserDeletionService
{
    public function __construct(private CourseFileService $files) {}

    public function academicDependencies(User $user): array
    {
        if ($user->rol?->nombre !== 'profesor') {
            return [];
        }

        $dependencias = [];

        if (Curso::query()->where('profesor_id', $user->id)->exists()) {
            $dependencias[] = 'cursos';
        }

        if (Tarea::query()->where('profesor_id', $user->id)->exists()) {
            $dependencias[] = 'tareas';
        }

        if (Examen::query()->where('profesor_id', $user->id)->exists()) {
            $dependencias[] = 'exámenes';
        }

        if (Calificacion::query()->where('profesor_id', $user->id)->exists()) {
            $dependencias[] = 'calificaciones';
        }

        return $dependencias;
    }

    public function delete(User $user): void
    {
        DB::transaction(function () use ($user) {
            $this->files->deleteForUser($user);

            $user->deleteProfilePhoto();
            $user->tokens->each->delete();
            $user->delete();
        });
    }
}

<?php

namespace App\Http\Controllers\Professor\Concerns;

use App\Models\Curso;
use App\Models\Leccion;
use App\Models\Modulo;
use App\Services\CourseFileService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

trait ResolvesCourseContent
{
    protected function ownCourse(Curso $curso): Curso
    {
        if ((int) $curso->profesor_id !== (int) Auth::id()) {
            abort(403);
        }

        return $curso;
    }

    protected function moduleOf(Curso $curso, Modulo $modulo): Modulo
    {
        if ((int) $modulo->curso_id !== (int) $curso->id) {
            abort(404);
        }

        return $modulo;
    }

    protected function lessonOf(Modulo $modulo, Leccion $leccion): Leccion
    {
        if ((int) $leccion->modulo_id !== (int) $modulo->id) {
            abort(404);
        }

        return $leccion;
    }

    protected function resolveLesson(Curso $curso, Modulo $modulo, Leccion $leccion): void
    {
        $this->ownCourse($curso);
        $this->moduleOf($curso, $modulo);
        $this->lessonOf($modulo, $leccion);
    }

    protected function normalizeOrder(Collection $items): void
    {
        foreach ($items->values() as $index => $item) {
            if ((int) $item->orden !== $index + 1) {
                $item->orden = $index + 1;
                $item->save();
            }
        }
    }

    protected function moveItem(Collection $items, int $id, string $direction): void
    {
        $items = $items->values();

        $index = $items->search(fn ($item) => (int) $item->id === $id);

        if ($index === false) {
            return;
        }

        $target = $direction === 'up' ? $index - 1 : $index + 1;

        if ($target < 0 || $target >= $items->count()) {
            return;
        }

        $list = $items->all();

        [$list[$index], $list[$target]] = [$list[$target], $list[$index]];

        $this->normalizeOrder(collect($list));
    }

    protected function lessonHasBlockers(Leccion $leccion): bool
    {
        return $leccion->tareas()->exists() || $leccion->examenes()->exists();
    }

    protected function deleteLessonCascade(Leccion $leccion): void
    {
        app(CourseFileService::class)->deleteForLesson($leccion);

        $leccion->materiales()->delete();
        $leccion->videos()->delete();
        $leccion->progresos()->delete();
        $leccion->delete();
    }
}

<?php

namespace App\Http\Controllers\Professor;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Professor\Concerns\ResolvesCourseContent;
use App\Models\Curso;

class CourseContentController extends Controller
{
    use ResolvesCourseContent;

    public function show(Curso $curso)
    {
        $this->ownCourse($curso);

        $curso->load([
            'materia',
            'modulos.lecciones' => fn ($query) => $query->withCount(['videos', 'materiales']),
        ]);

        $estudiantes = $curso->inscripciones()->where('estado', 'activo')->count();

        return view('professor.courses.structure', compact('curso', 'estudiantes'));
    }

    public function regenerateCode(Curso $curso)
{
    $this->ownCourse($curso);

    $curso->forceFill([
        'codigo_clase' => Curso::generarCodigo(),
        'codigo_acceso' => null,
    ])->save();

    return back()->with(
        'success',
        'Se generó un nuevo código de clase.'
    );
}
}

<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Curso;
use App\Models\Inscripcion;
use Illuminate\Support\Facades\Auth;

class RecommendationController extends Controller
{
    public function index()
    {
        $estudianteId = Auth::id();

        $inscritos = Inscripcion::cursoIdsDe($estudianteId);

        $materiaIds = Curso::query()
            ->whereIn('id', $inscritos)
            ->whereNotNull('materia_id')
            ->distinct()
            ->pluck('materia_id')
            ->all();

        $consulta = Curso::query()
            ->with('materia', 'profesor')
            ->withCount([
                'inscripciones as estudiantes_count' =>
                    fn ($query) => $query->where('estado', 'activo'),
            ])
            ->where('estado', 'publicado')
            ->whereNotIn('id', $inscritos);

        if ($materiaIds !== []) {
            $marcadores = implode(', ', array_fill(0, count($materiaIds), '?'));
            $consulta->orderByRaw("CASE WHEN materia_id IN ($marcadores) THEN 1 ELSE 0 END DESC", $materiaIds);
        }

        $cursos = $consulta->orderByDesc('estudiantes_count')->orderBy('id')->limit(9)->get();

        foreach ($cursos as $curso) {
            $curso->motivo = in_array($curso->materia_id, $materiaIds, true)
                ? 'Porque estudias '.($curso->materia?->nombre ?? 'esta materia')
                : 'Popular entre los estudiantes';
        }

        return view('student.recommendations.index', compact('cursos'));
    }
}

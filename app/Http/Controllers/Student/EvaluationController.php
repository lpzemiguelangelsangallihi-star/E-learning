<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\StudentEvaluationService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class EvaluationController extends Controller
{
    public function __construct(
        private StudentEvaluationService $evaluaciones
    ) {
    }

    /**
     * Evaluaciones pendientes.
     */
    public function index()
    {
        $pendientes = $this->paginar($this->evaluaciones->pending(Auth::id()), 12);

        return view('student.evaluations.index', compact('pendientes'));
    }

    /**
     * Historial de evaluaciones.
     */
    public function history()
    {
        $historial = $this->paginar($this->evaluaciones->history(Auth::id()), 20);

        return view('student.evaluations.history', compact('historial'));
    }

    private function paginar(Collection $evaluaciones, int $porPagina): LengthAwarePaginator
    {
        $total = $evaluaciones->count();
        $ultimaPagina = max(1, (int) ceil($total / $porPagina));
        $pagina = min(LengthAwarePaginator::resolveCurrentPage(), $ultimaPagina);

        return new LengthAwarePaginator(
            $evaluaciones->forPage($pagina, $porPagina)->values(),
            $total,
            $porPagina,
            $pagina,
            ['path' => LengthAwarePaginator::resolveCurrentPath()]
        );
    }
}

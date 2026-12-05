<?php

namespace App\Livewire\Estudiante;

use App\Models\IopMatrizMarkov;
use App\Models\IopSeguimiento;
use App\Services\IOP\AccesoLeccionIOPService;
use App\Services\IOP\MarkovService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ProyeccionMarkov extends Component
{
    #[Locked]
    public int $leccionId;

    public int $ciclos = 3;

    public function updatedCiclos(): void
    {
        $this->ciclos = max(1, min(10, $this->ciclos));
    }

    public function placeholder(): string
    {
        return <<<'BLADE'
            <x-ui.card>
                <h2 class="text-base font-bold text-slate-800">Proyección de Markov</h2>
                <p class="mt-2 text-sm text-slate-500" role="status">Cargando proyección…</p>
            </x-ui.card>
            BLADE;
    }

    public function render(AccesoLeccionIOPService $acceso, MarkovService $markov)
    {
        $estudiante = Auth::user();
        abort_unless($estudiante, 401);

        $acceso->autorizar($estudiante, $this->leccionId);

        $estado = IopSeguimiento::query()
            ->where('estudiante_id', $estudiante->id)
            ->where('leccion_id', $this->leccionId)
            ->whereNotNull('intento_diagnostico_id')
            ->value('estado_actual');

        $vectorActual = match ($estado) {
            'S1' => [1, 0, 0, 0],
            'S2' => [0, 1, 0, 0],
            'S3' => [0, 0, 1, 0],
            'S4' => [0, 0, 0, 1],
            default => null,
        };

        $matrizReal = IopMatrizMarkov::query()
            ->where('leccion_id', $this->leccionId)
            ->where('origen', 'evaluacion')
            ->orderByDesc('version')
            ->orderByDesc('id')
            ->first();

        $matrizActualizada = false;

        if ($matrizReal) {
            $transiciones = DB::table('iop_transiciones as t')
                ->join('iop_seguimientos as s', 's.id', '=', 't.seguimiento_id')
                ->where('s.leccion_id', $this->leccionId)
                ->where('t.origen', 'evaluacion')
                ->count();

            $matrizActualizada = (int) array_sum($matrizReal->totales ?? []) === $transiciones;
        }

        $usaMatrizReal = $matrizReal?->completa && $matrizActualizada && is_array($matrizReal->probabilidades);
        $matriz = $usaMatrizReal ? $matrizReal->probabilidades : MarkovService::MATRIZ_EJEMPLO;

        return view('livewire.estudiante.proyeccion-markov', [
            'matrizReal' => $matrizReal,
            'matrizActualizada' => $matrizActualizada,
            'usaMatrizReal' => $usaMatrizReal,
            'proyeccion' => $vectorActual === null ? null : $markov->proyectar($vectorActual, $matriz, $this->ciclos),
        ]);
    }
}

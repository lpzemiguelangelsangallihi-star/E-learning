<?php

namespace App\Services\IOP;

use InvalidArgumentException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class MarkovService
{
    public const MATRIZ_EJEMPLO = [
        [0.40, 0.45, 0.15, 0.00],
        [0.15, 0.45, 0.30, 0.10],
        [0.05, 0.15, 0.50, 0.30],
        [0.00, 0.00, 0.00, 1.00],
    ];
    public function __construct(
        private MarkovApiClient $apiClient
    ) {}

    public function validarMatriz(array $matriz): void
    {
        if (count($matriz) !== 4) {
            throw new InvalidArgumentException(
                'La matriz debe tener 4 filas.'
            );
        }

        foreach ($matriz as $fila) {
            if (!is_array($fila) || count($fila) !== 4) {
                throw new InvalidArgumentException(
                    'Cada fila debe tener 4 columnas.'
                );
            }

            $suma = 0.0;

            foreach ($fila as $probabilidad) {
                if (
                    !is_numeric($probabilidad) ||
                    !is_finite((float) $probabilidad) ||
                    $probabilidad < 0 ||
                    $probabilidad > 1
                ) {
                    throw new InvalidArgumentException(
                        'Probabilidad inválida.'
                    );
                }

                $suma += (float) $probabilidad;
            }

            if (abs($suma - 1.0) > 0.000001) {
                throw new InvalidArgumentException(
                    'Cada fila debe sumar 1.'
                );
            }
        }

        $absorbente = [0, 0, 0, 1];

        foreach ($absorbente as $j => $valor) {
            if (abs($matriz[3][$j] - $valor) > 0.000001) {
                throw new InvalidArgumentException(
                    'S4 debe ser un estado absorbente.'
                );
            }
        }
    }

    public function validarVector(array $vector): void
    {
        if (count($vector) !== 4) {
            throw new InvalidArgumentException(
                'El vector inicial debe tener 4 valores.'
            );
        }

        $suma = 0.0;

        foreach ($vector as $probabilidad) {
            if (
                !is_numeric($probabilidad) ||
                !is_finite((float) $probabilidad) ||
                $probabilidad < 0 ||
                $probabilidad > 1
            ) {
                throw new InvalidArgumentException(
                    'Vector de probabilidades inválido.'
                );
            }

            $suma += (float) $probabilidad;
        }

        if (abs($suma - 1.0) > 0.000001) {
            throw new InvalidArgumentException(
                'El vector debe sumar 1.'
            );
        }
    }

    private function multiplicarMatrices(
        array $a,
        array $b
    ): array {
        $resultado = array_fill(
            0, 4, array_fill(0, 4, 0.0)
        );

        for ($i = 0; $i < 4; $i++) {
            for ($j = 0; $j < 4; $j++) {
                for ($k = 0; $k < 4; $k++) {
                    $resultado[$i][$j] +=
                        $a[$i][$k] * $b[$k][$j];
                }
            }
        }

        return $resultado;
    }

    public function potenciaMatriz(
        array $matriz,
        int $n
    ): array {
        $this->validarMatriz($matriz);

        if ($n < 0) {
            throw new InvalidArgumentException(
                'El número de ciclos no puede ser negativo.'
            );
        }

        $resultado = [
            [1, 0, 0, 0],
            [0, 1, 0, 0],
            [0, 0, 1, 0],
            [0, 0, 0, 1],
        ];

        $base = $matriz;

        while ($n > 0) {
            if ($n % 2 === 1) {
                $resultado = $this->multiplicarMatrices(
                    $resultado,
                    $base
                );
            }

            $base = $this->multiplicarMatrices(
                $base,
                $base
            );

            $n = intdiv($n, 2);
        }

        return $resultado;
    }


    public function proyectar(
        array $vectorInicial,
        array $matriz,
        int $ciclos
    ): array {
        $this->validarVector($vectorInicial);
        $this->validarMatriz($matriz);

        if ($ciclos < 0) {
            throw new InvalidArgumentException(
                'El número de ciclos no puede ser negativo.'
            );
        }

        if (config('services.markov.enabled', false)) {
            try {
                $resultado = $this->apiClient->proyectar(
                    $vectorInicial,
                    $matriz,
                    $ciclos
                );

                Log::info(
                    'Markov proyectado mediante Spring Boot',
                    [
                        'ciclos' => $ciclos,
                        'proyeccion' => $resultado,
                    ]
                );

                return $resultado;

            } catch (Throwable $e) {
                Log::warning(
                    'Fallo del microservicio Markov',
                    [
                        'error' => $e->getMessage(),
                    ]
                );
            }
        }

        $potencia = $this->potenciaMatriz(
            $matriz,
            $ciclos
        );

        $resultado = array_fill(0, 4, 0.0);

        for ($j = 0; $j < 4; $j++) {
            for ($i = 0; $i < 4; $i++) {
                $resultado[$j] +=
                    $vectorInicial[$i] * $potencia[$i][$j];
            }
        }

        return $resultado;
    }

    public function estimarMatriz(
        string $origen = 'simulacion',
        ?int $leccionId = null,
        int $minimoObservaciones = 1
    ): array {
        if (!in_array($origen, ['simulacion', 'evaluacion'], true)) {
            throw new InvalidArgumentException(
                'Origen de datos inválido.'
            );
        }

        if ($minimoObservaciones < 1) {
            throw new InvalidArgumentException(
                'El mínimo de observaciones debe ser positivo.'
            );
        }

        $estados = ['S1', 'S2', 'S3', 'S4'];

        $conteos = array_fill(
            0,
            4,
            array_fill(0, 4, 0)
        );

        $consulta = DB::table('iop_transiciones as t')
            ->join(
                'iop_seguimientos as s',
                's.id',
                '=',
                't.seguimiento_id'
            )
            ->where('t.origen', $origen);

        if ($leccionId !== null) {
            $consulta->where('s.leccion_id', $leccionId);
        }

        $registros = $consulta
            ->select(
                't.estado_anterior',
                't.estado_siguiente'
            )
            ->selectRaw('COUNT(*) as cantidad')
            ->groupBy(
                't.estado_anterior',
                't.estado_siguiente'
            )
            ->get();

        foreach ($registros as $registro) {
            $i = array_search(
                $registro->estado_anterior,
                $estados,
                true
            );

            $j = array_search(
                $registro->estado_siguiente,
                $estados,
                true
            );

            if ($i === false || $j === false) {
                throw new InvalidArgumentException(
                    'Existen transiciones con estados inválidos.'
                );
            }

            $conteos[$i][$j] = (int) $registro->cantidad;
        }

        $probabilidades = [];
        $totales = [];

        
        if (config('services.markov.enabled', false)) {
            try {
                $estimacion = $this->apiClient->estimar(
                    $conteos,
                    $minimoObservaciones
                );

                Log::info(
                    'Matriz Markov estimada mediante Spring Boot',
                    [
                        'origen' => $origen,
                        'leccion_id' => $leccionId,
                        'completa' => $estimacion['completa'],
                    ]
                );

                return [
                    'origen' => $origen,
                    'leccion_id' => $leccionId,
                    ...$estimacion,
                ];

            } catch (Throwable $e) {
                Log::warning(
                    'Fallo al estimar Markov mediante Spring Boot',
                    [
                        'error' => $e->getMessage(),
                    ]
                );
            }
        }

        $probabilidades = [];
        $totales = [];

        for ($i = 0; $i < 4; $i++) {

            $total = array_sum($conteos[$i]);
            $totales[] = $total;

            if ($i === 3) {
                $probabilidades[] = [0.0, 0.0, 0.0, 1.0];
                continue;
            }

            if ($total < $minimoObservaciones) {
                $probabilidades[] = null;
                continue;
            }

            $fila = [];

            for ($j = 0; $j < 4; $j++) {
                $fila[] = $conteos[$i][$j] / $total;
            }

            $probabilidades[] = $fila;
        }

        $completa = true;

        for ($i = 0; $i < 3; $i++) {
            if ($probabilidades[$i] === null) {
                $completa = false;
                break;
            }
        }

        return [
            'origen' => $origen,
            'leccion_id' => $leccionId,
            'conteos' => $conteos,
            'totales' => $totales,
            'probabilidades' => $probabilidades,
            'completa' => $completa,
            'minimo_observaciones' => $minimoObservaciones,
        ];
    }
}
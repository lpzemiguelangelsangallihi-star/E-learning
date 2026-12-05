<?php

namespace App\Services\IOP;

use InvalidArgumentException;

class NormalizadorCalificacionService
{
    public function normalizar(
        float $calificacion,
        float $puntajeMaximo
    ): int {
        if (
            !is_finite($calificacion) ||
            !is_finite($puntajeMaximo) ||
            $puntajeMaximo <= 0 ||
            $calificacion < 0 ||
            $calificacion > $puntajeMaximo
        ) {
            throw new InvalidArgumentException(
                'La calificación o el puntaje máximo son inválidos.'
            );
        }

        $porcentaje = (
            $calificacion / $puntajeMaximo
        ) * 100;

        return (int) round(
            $porcentaje,
            0,
            PHP_ROUND_HALF_UP
        );
    }
}

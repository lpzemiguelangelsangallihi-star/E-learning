<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;

final class ArchivosPrivados
{
    public const MINUTOS_VIGENCIA = 30;

    public static function url(string $nombreRuta, string $parametro, Model $modelo): string
    {
        return URL::temporarySignedRoute(
            $nombreRuta,
            now()->addMinutes(self::MINUTOS_VIGENCIA),
            [$parametro => $modelo]
        );
    }
}

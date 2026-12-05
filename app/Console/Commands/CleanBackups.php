<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class CleanBackups extends Command
{
    protected $signature = 'backup:clean {--keep= : Cantidad de respaldos a conservar} {--dry-run : Mostrar qué se borraría sin borrar}';

    protected $description = 'Elimina respaldos antiguos de la base de datos, conservando las últimas N copias.';

    public function handle(): int
    {
        $keep = $this->option('keep');

        if ($keep === null) {
            $keep = config('backup.conservar', 8);
        }

        $keep = (int) $keep;

        if ($keep < 1) {
            $this->error('El valor de --keep debe ser un entero mayor o igual a 1.');

            return 1;
        }

        $dryRun = $this->option('dry-run');

        $files = Storage::disk('local')->files('backups');

        $patron = '/^backup_(\d{8}_\d{6})\.sql$/';

        $respaldoPorFecha = [];

        foreach ($files as $archivo) {
            $nombre = basename($archivo);

            if (! preg_match($patron, $nombre, $coincidencias)) {
                continue;
            }

            $fecha = Carbon::createFromFormat('Ymd_His', $coincidencias[1]);

            $respaldoPorFecha[$archivo] = $fecha;
        }

        // Ordenar del más reciente al más antiguo.
        arsort($respaldoPorFecha);

        $total = count($respaldoPorFecha);

        if ($total === 0) {
            $this->info('No hay respaldos para limpiar.');

            return 0;
        }

        $aConservar = array_slice(array_keys($respaldoPorFecha), 0, $keep);
        $aEliminar = array_diff(array_keys($respaldoPorFecha), $aConservar);

        // Nunca eliminar el respaldo más reciente (por seguridad adicional).
        $masReciente = array_keys($respaldoPorFecha)[0] ?? null;
        $aEliminar = array_values(array_diff($aEliminar, [$masReciente]));

        if (count($aEliminar) === 0) {
            $this->info("No hay respaldos antiguos que eliminar. Se conservan los {$total} existentes (límite: {$keep}).");

            return 0;
        }

        $eliminados = 0;

        foreach ($aEliminar as $archivo) {
            $nombre = basename($archivo);

            if ($dryRun) {
                $this->line("[dry-run] Se eliminaría: {$nombre}");
                Log::info('backup:clean [dry-run] se eliminaría: '.$nombre);
                $eliminados++;

                continue;
            }

            $exito = Storage::disk('local')->delete($archivo);

            if ($exito) {
                $eliminados++;
                $this->info("Eliminado: {$nombre}");
                Log::info('backup:clean eliminado: '.$nombre);
            } else {
                $this->error("No se pudo eliminar: {$nombre}");
                Log::warning('backup:clean no se pudo eliminar: '.$nombre);
            }
        }

        $verb = $dryRun ? 'se eliminarían' : 'se eliminaron';

        $this->info("{$verb} {$eliminados} respaldo(s) antiguo(s). Se conservan las últimas {$keep} copia(s).");

        return 0;
    }
}

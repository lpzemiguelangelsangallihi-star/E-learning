<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
});

function crearRespaldo(string $fecha): void
{
    Storage::disk('local')->put('backups/backup_'.$fecha.'.sql', '-- contenido de prueba');
}

function crearSubido(string $sufijo): void
{
    Storage::disk('local')->put('backups/subido_'.$sufijo.'.sql', '-- archivo subido');
}

it('conserva los últimos 3 respaldos y borra los demás', function () {
    crearRespaldo('20260101_000000');
    crearRespaldo('20260102_000000');
    crearRespaldo('20260103_000000');
    crearRespaldo('20260104_000000');
    crearRespaldo('20260105_000000');

    $codigo = Artisan::call('backup:clean', ['--keep' => 3]);

    expect($codigo)->toBe(0);

    $archivos = Storage::disk('local')->files('backups');

    expect($archivos)->toHaveCount(3);
    expect($archivos)->toContain('backups/backup_20260103_000000.sql');
    expect($archivos)->toContain('backups/backup_20260104_000000.sql');
    expect($archivos)->toContain('backups/backup_20260105_000000.sql');
    expect($archivos)->not->toContain('backups/backup_20260101_000000.sql');
    expect($archivos)->not->toContain('backups/backup_20260102_000000.sql');
});

it('no borra archivos subido_* aunque excedan el límite', function () {
    crearRespaldo('20260101_000000');
    crearRespaldo('20260102_000000');
    crearSubido('20260103_000000');
    crearSubido('20260104_000000');

    $codigo = Artisan::call('backup:clean', ['--keep' => 1]);

    expect($codigo)->toBe(0);

    $archivos = Storage::disk('local')->files('backups');

    // 1 backup conservado + 2 archivos subido_* (nunca se borran)
    expect($archivos)->toHaveCount(3);
    expect($archivos)->toContain('backups/backup_20260102_000000.sql');
    expect($archivos)->toContain('backups/subido_20260103_000000.sql');
    expect($archivos)->toContain('backups/subido_20260104_000000.sql');
    expect($archivos)->not->toContain('backups/backup_20260101_000000.sql');
});

it('--dry-run no borra ningún archivo', function () {
    crearRespaldo('20260101_000000');
    crearRespaldo('20260102_000000');
    crearRespaldo('20260103_000000');

    $codigo = Artisan::call('backup:clean', ['--keep' => 1, '--dry-run' => true]);

    expect($codigo)->toBe(0);

    $archivos = Storage::disk('local')->files('backups');

    expect($archivos)->toHaveCount(3);
});

it('no borra el respaldo más reciente aunque se use --keep=1', function () {
    crearRespaldo('20260101_000000');
    crearRespaldo('20260102_000000');
    crearRespaldo('20260103_000000');

    $codigo = Artisan::call('backup:clean', ['--keep' => 1]);

    expect($codigo)->toBe(0);

    $archivos = Storage::disk('local')->files('backups');

    expect($archivos)->toHaveCount(1);
    expect($archivos)->toContain('backups/backup_20260103_000000.sql');
});

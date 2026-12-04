<?php

namespace App\Models;

use App\Events\NotificacionCreada;
use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Log;

class Notificacion extends Model
{
    use HasPublicUlid;

    protected $table = 'notificaciones';

    public const CREATED_AT = 'creado_en';

    public const UPDATED_AT = null;

    protected $fillable = [
        'usuario_id',
        'titulo',
        'mensaje',
        'tipo',
        'leida',
        'tarea_id',
        'ulid',
    ];

    protected static function booted(): void
    {
        // Tiempo real: avisa al navegador del usuario. Un fallo del servidor
        // WebSocket nunca debe impedir que la notificación quede guardada.
        static::created(function (Notificacion $notificacion) {
            try {
                event(new NotificacionCreada($notificacion));
            } catch (\Throwable $e) {
                Log::warning('No se pudo emitir la notificación en tiempo real: '.$e->getMessage());
            }
        });
    }

    protected function casts(): array
    {
        return [
            'leida' => 'boolean',
        ];
    }

    public function tarea(): BelongsTo
    {
        return $this->belongsTo(Tarea::class, 'tarea_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}

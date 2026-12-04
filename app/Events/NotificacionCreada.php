<?php

namespace App\Events;

use App\Models\Notificacion;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Se emite en cuanto se crea una notificación y llega al navegador del
 * usuario destinatario a través de su canal privado (Laravel Reverb).
 */
class NotificacionCreada implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(public Notificacion $notificacion)
    {
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('usuarios.'.$this->notificacion->usuario_id)];
    }

    public function broadcastAs(): string
    {
        return 'notificacion.creada';
    }

    public function broadcastWith(): array
    {
        $n = $this->notificacion;

        return [
            'ulid' => $n->ulid,
            'titulo' => $n->titulo,
            'mensaje' => $n->mensaje,
            'tipo' => $n->tipo,
            'creado_en' => ($n->creado_en ?? now())->format('d/m/Y H:i'),
            'tarea_url' => $this->tareaUrl(),
            'leer_url' => route('notificaciones.leida', $n),
            'no_leidas' => Notificacion::query()
                ->where('usuario_id', $n->usuario_id)
                ->where('leida', false)
                ->count(),
        ];
    }

    private function tareaUrl(): ?string
    {
        $tarea = $this->notificacion->tarea;

        return $tarea && $tarea->estado === 'publicada'
            ? route('student.evaluations.task.show', $tarea)
            : null;
    }
}

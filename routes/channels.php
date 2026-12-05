<?php

use Illuminate\Support\Facades\Broadcast;

// Cada usuario solo puede escuchar su propio canal de notificaciones.
Broadcast::channel('usuarios.{id}', function ($user, $id) {
    return (int) $user->getAuthIdentifier() === (int) $id;
});

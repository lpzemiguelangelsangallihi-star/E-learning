<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('usuarios.{id}', function ($user, $id) {
    return (int) $user->getAuthIdentifier() === (int) $id;
});

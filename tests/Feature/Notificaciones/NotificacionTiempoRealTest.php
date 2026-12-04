<?php

use App\Events\NotificacionCreada;
use App\Models\Notificacion;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    $rol = Rol::create(['nombre' => 'Estudiante', 'descripcion' => 'Pruebas']);

    $this->estudiante = User::create([
        'rol_id' => $rol->id,
        'nombre' => 'Ana',
        'apellido_paterno' => 'Pérez',
        'apellido_materno' => 'López',
        'email' => 'ana.tiempo.real@example.com',
        'password' => 'password',
    ]);
});

it('emite un evento al crear una notificación', function () {
    Event::fake([NotificacionCreada::class]);

    Notificacion::create([
        'usuario_id' => $this->estudiante->id,
        'titulo' => 'Nueva tarea pendiente',
        'mensaje' => 'Revisa las instrucciones.',
    ]);

    Event::assertDispatched(NotificacionCreada::class);
});

it('emite por el canal privado del destinatario con el contador de no leídas', function () {
    $notificacion = Notificacion::create([
        'usuario_id' => $this->estudiante->id,
        'titulo' => 'Aviso',
        'mensaje' => 'Mensaje',
    ]);

    $evento = new NotificacionCreada($notificacion);
    $canal = $evento->broadcastOn()[0];

    expect($canal)->toBeInstanceOf(PrivateChannel::class)
        ->and($canal->name)->toBe('private-usuarios.'.$this->estudiante->id)
        ->and($evento->broadcastAs())->toBe('notificacion.creada')
        ->and($evento->broadcastWith())
        ->toMatchArray(['titulo' => 'Aviso', 'no_leidas' => 1]);
});

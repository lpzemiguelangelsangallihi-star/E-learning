# Notificaciones en tiempo real (Laravel Reverb)

Cada vez que se crea una `Notificacion` (tarea publicada, tarea por vencer, etc.)
se emite el evento `App\Events\NotificacionCreada` por el canal privado
`private-usuarios.{id}`. El navegador del estudiante lo recibe al instante:
actualiza el contador de la campana, muestra un aviso emergente e inserta la
notificación en la bandeja si está abierta.

## Puesta en marcha

```bash
composer update laravel/reverb      # añade Reverb al composer.lock
npm install                         # laravel-echo y pusher-js
php artisan reverb:install --no-interaction   # opcional: genera REVERB_APP_ID/KEY/SECRET en .env
```

Si no usas `reverb:install`, copia el bloque `REVERB_*` de `.env.example` a `.env`
y rellena `REVERB_APP_ID`, `REVERB_APP_KEY` y `REVERB_APP_SECRET` con valores propios.
Asegúrate de tener `BROADCAST_CONNECTION=reverb`.

Luego arranca todo con `composer dev` (incluye `php artisan reverb:start`) o por separado:

```bash
php artisan reverb:start
npm run dev
php artisan serve
```

## Archivos
- `app/Events/NotificacionCreada.php` – evento (ShouldBroadcastNow).
- `app/Models/Notificacion.php` – dispara el evento en `created` (un fallo de Reverb solo se registra en el log).
- `routes/channels.php`, `bootstrap/app.php` – autorización del canal privado.
- `config/broadcasting.php`, `config/reverb.php` – configuración.
- `resources/js/notificaciones.js` – Echo, contador, toast y bandeja en vivo.
- `resources/views/components/shell/layout.blade.php`, `notificaciones/index.blade.php` – marcadores `data-notif-*`.

En producción usa `REVERB_SCHEME=https` detrás de un proxy TLS y limita `allowed_origins` en `config/reverb.php`.

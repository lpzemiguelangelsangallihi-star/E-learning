import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

/**
 * Notificaciones en tiempo real (Laravel Reverb + Echo).
 * Solo se activa si el layout publica <meta name="notif-user-id">.
 */
window.Pusher = Pusher;

const escapar = (texto) => {
    const div = document.createElement('div');
    div.textContent = texto ?? '';
    return div.innerHTML;
};

const actualizarContador = (total) => {
    const badge = document.querySelector('[data-notif-badge]');
    if (badge) {
        badge.dataset.count = total;
        badge.textContent = total > 99 ? '99+' : total;
        badge.classList.toggle('hidden', total <= 0);
        badge.classList.toggle('flex', total > 0);
    }

    const resumen = document.querySelector('[data-notif-total]');
    if (resumen) {
        resumen.textContent = total;
    }
};

const insertarEnBandeja = (n) => {
    const lista = document.querySelector('[data-notif-list]');

    // Solo en la primera página y si el filtro admite no leídas.
    if (!lista || lista.dataset.notifFiltro === 'leidas' || lista.dataset.notifPagina !== '1') {
        return;
    }

    // Quita el estado vacío si estaba visible.
    lista.querySelector('[data-notif-vacio]')?.remove();
    if (!lista.querySelector('article')) {
        lista.innerHTML = '';
    }

    const enlaceTarea = n.tarea_url
        ? `<a href="${escapar(n.tarea_url)}" class="mt-3 inline-flex items-center gap-2 text-sm font-semibold text-blue-700 hover:text-blue-900">Ver tarea <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>`
        : '';

    const tipo = n.tipo ? n.tipo.charAt(0).toUpperCase() + n.tipo.slice(1) : '';

    const articulo = document.createElement('article');
    articulo.className = 'flex flex-col gap-4 border-b border-slate-100 bg-blue-50/50 p-5 last:border-b-0 sm:flex-row sm:items-start';
    articulo.innerHTML = `
        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-blue-100 text-blue-700">
            <i class="fa-solid fa-bell" aria-hidden="true"></i>
        </div>
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
                <h3 class="font-semibold text-slate-800">${escapar(n.titulo)}</h3>
                <span class="rounded-full bg-blue-100 px-2 py-0.5 text-xs font-semibold text-blue-700">Nueva</span>
                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600">${escapar(tipo)}</span>
            </div>
            <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-600">${escapar(n.mensaje)}</p>
            ${enlaceTarea}
            <p class="mt-3 text-xs text-slate-400">${escapar(n.creado_en)}</p>
        </div>
        <form method="POST" action="${escapar(n.leer_url)}">
            <input type="hidden" name="_token" value="${escapar(lista.dataset.csrf)}">
            <input type="hidden" name="_method" value="PATCH">
            <button type="submit" class="inline-flex items-center gap-2 rounded-lg border border-blue-200 px-3 py-2 text-sm font-medium text-blue-700 transition hover:bg-blue-100">
                <i class="fa-solid fa-check" aria-hidden="true"></i> Marcar como leída
            </button>
        </form>`;

    lista.prepend(articulo);
};

const mostrarToast = (n) => {
    if (!window.Swal) {
        return;
    }

    window.Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'info',
        title: n.titulo,
        text: n.mensaje,
        showConfirmButton: false,
        timer: 6000,
        timerProgressBar: true,
    });
};

/**
 * Vuelve a pedir la página actual y reemplaza solo los bloques marcados con
 * data-live-refresh (p. ej. "Por hacer" y la lista de evaluaciones).
 */
const refrescarBloques = async () => {
    const bloques = document.querySelectorAll('[data-live-refresh]');

    if (!bloques.length) {
        return;
    }

    try {
        const respuesta = await fetch(window.location.href, {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        });

        if (!respuesta.ok) {
            return;
        }

        const html = new DOMParser().parseFromString(await respuesta.text(), 'text/html');

        bloques.forEach((bloque) => {
            const nuevo = html.querySelector(`[data-live-refresh="${bloque.dataset.liveRefresh}"]`);

            if (nuevo) {
                bloque.innerHTML = nuevo.innerHTML;
            }
        });
    } catch (e) {
        // Sin conexión: el bloque se actualizará en la próxima carga.
    }
};

const iniciar = () => {
    const userId = document.querySelector('meta[name="notif-user-id"]')?.content;
    const key = import.meta.env.VITE_REVERB_APP_KEY;

    if (!userId || !key) {
        return;
    }

    const esquema = import.meta.env.VITE_REVERB_SCHEME ?? 'http';

    window.Echo = new Echo({
        broadcaster: 'reverb',
        key,
        wsHost: import.meta.env.VITE_REVERB_HOST,
        wsPort: import.meta.env.VITE_REVERB_PORT ?? 80,
        wssPort: import.meta.env.VITE_REVERB_PORT ?? 443,
        forceTLS: esquema === 'https',
        enabledTransports: ['ws', 'wss'],
        // Autenticación del canal privado con la sesión web y el token CSRF.
        authEndpoint: '/broadcasting/auth',
        auth: {
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
            },
        },
    });

    window.Echo
        .private(`usuarios.${userId}`)
        .listen('.notificacion.creada', (n) => {
            actualizarContador(n.no_leidas);
            insertarEnBandeja(n);
            mostrarToast(n);
            refrescarBloques();
        });
};

document.addEventListener('DOMContentLoaded', iniciar);

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    private const PANELES = [
        'administrador' => 'admin.dashboard',
        'profesor' => 'professor.dashboard',
        'estudiante' => 'student.dashboard',
    ];

    public function handle(
        Request $request,
        Closure $next,
        string ...$roles
    ): Response {

        $user = $request->user();

        if (! $user) {
            abort(401);
        }

        $rol = $user->rol?->nombre;

        if (! $rol || ! in_array($rol, $roles, true)) {

            $panel = self::PANELES[$rol] ?? null;

            if ($panel && $request->isMethod('GET') && ! $request->expectsJson()) {
                return redirect()
                    ->route($panel)
                    ->with('error', 'No tienes permiso para acceder a esa sección.');
            }

            abort(403, 'No tienes permiso para acceder a esta sección.');
        }

        return $next($request);
    }
}

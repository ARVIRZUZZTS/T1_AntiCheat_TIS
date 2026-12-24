<?php

/**
 * @file    EnsurePuedeGestionarAuxiliares.php
 *
 * @author  Diego Tejerina <josediegotejerinamolina@gmail.com>
 *
 * Restringe la creación y asignación de auxiliares según el permiso del usuario.
 *
 * @changelog
 * - [Diego Tejerina] Restricción para coordinadores.
 * - [Valery D. Ortuno P] Permisos separados de creación y asignación.
 */

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePuedeGestionarAuxiliares
{
    /**
     * @param  string|null  $permiso  'crear' (Crear auxiliar),
     *                                'asignar' (Asignar auxiliar) o null
     *                                (cualquiera de los dos).
     */
    public function handle(Request $request, Closure $next, ?string $permiso = null): Response
    {
        $usuario = $request->user();

        $permitido = $usuario !== null && match ($permiso) {
            'crear' => $usuario->puedeCrearAuxiliares(),
            'asignar' => $usuario->puedeAsignarAuxiliares(),
            default => $usuario->puedeGestionarAuxiliares(),
        };

        if (! $permitido) {
            abort(403);
        }

        return $next($request);
    }
}

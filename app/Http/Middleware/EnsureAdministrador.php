<?php

/**
 * @file    EnsureAdministrador.php
 *
 * @author  T1 - Tech One SRL
 *
 * @created 2026-11-30
 *
 * @description
 * Restringe las vistas del administrador (Usuarios, Roles y permisos, Bitácora,
 * Backups) a los usuarios con rol administrador. Un docente o auxiliar que entre
 * por la URL recibe acceso denegado (403).
 *
 * @changelog
 * - 2026-11-30  [T1]  feat: creación inicial (acceso solo administrador).
 *
 * @see  App\Models\Usuario::esAdministrador()
 */

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdministrador
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if ($usuario === null || ! $usuario->esAdministrador()) {
            abort(403);
        }

        return $next($request);
    }
}

<?php

/**
 * @file    InicioAdminController.php
 *
 * @author  T1 - Tech One SRL
 *
 * @created 2026-11-30
 *
 * @description
 * Inicio propio del administrador: un resumen con accesos a sus secciones
 * (Usuarios, Roles y permisos, Bitácora, Backups) y algunos conteos. Solo lo
 * ve el administrador (middleware `administrador` en la ruta).
 *
 * @changelog
 * - 2026-11-30  [T1]  feat: inicio del administrador.
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bitacora;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Contracts\View\View;

class InicioAdminController extends Controller
{
    public function __invoke(): View
    {
        $totalUsuarios = Usuario::query()
            ->whereHas('roles', fn ($q) => $q->whereIn('nombre_rol', [Rol::NOMBRE_DOCENTE, Rol::NOMBRE_AUXILIAR]))
            ->whereDoesntHave('roles', fn ($q) => $q->where('nombre_rol', Rol::NOMBRE_ADMINISTRADOR))
            ->count();

        return view('pages.admin.inicio', [
            'totalUsuarios' => $totalUsuarios,
            'totalAcciones' => Bitacora::query()->count(),
        ]);
    }
}

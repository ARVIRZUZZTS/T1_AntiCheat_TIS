<?php

/**
 * @file    ListarUsuariosService.php
 *
 * @author  T1 - Tech One SRL
 *
 * @created 2026-11-30
 *
 * @description
 * Lista los usuarios que administra el administrador: docentes y auxiliares
 * (los administradores no se listan). Trae sus roles con una sola consulta
 * (sin N+1) y expone el estado de la cuenta y la bandera de protegido para la
 * vista de gestión de usuarios.
 *
 * @changelog
 * - 2026-11-30  [T1]  feat: listado de usuarios para el administrador.
 *
 * @see  App\Livewire\Admin\GestionUsuarios
 */

namespace App\Services\Usuario;

use App\Models\Rol;
use App\Models\Usuario;

class ListarUsuariosService
{
    /**
     * Docentes y auxiliares con sus roles y estado.
     *
     * @return list<array{id:int, nombre:string, usuario:string, correo:string, roles:list<string>, estado:string, protegido:bool}>
     */
    public function ejecutar(): array
    {
        $usuarios = Usuario::query()
            ->with('roles:id_rol,nombre_rol')
            ->whereHas('roles', fn ($q) => $q->whereIn('nombre_rol', [Rol::NOMBRE_DOCENTE, Rol::NOMBRE_AUXILIAR]))
            ->whereDoesntHave('roles', fn ($q) => $q->where('nombre_rol', Rol::NOMBRE_ADMINISTRADOR))
            ->orderBy('nombre_usuario')
            ->get(['id_usuario', 'cod_sis', 'correo', 'nombre_usuario', 'apellido', 'nombre', 'estado_cuenta', 'es_protegido']);

        return $usuarios->map(fn (Usuario $u): array => [
            'id' => (int) $u->id_usuario,
            'nombre' => trim(((string) $u->nombre_usuario).' '.((string) $u->apellido)),
            'usuario' => (string) $u->nombre_usuario,
            'correo' => (string) ($u->correo ?? ''),
            'roles' => $u->roles->pluck('nombre_rol')->all(),
            'estado' => (string) $u->estado_cuenta,
            'protegido' => (bool) $u->es_protegido,
        ])->all();
    }
}

<?php

/**
 * @file    GestionarUsuarioService.php
 *
 * @author  T1 - Tech One SRL
 *
 * @created 2026-11-30
 *
 * @description
 * Acciones del administrador sobre una cuenta de docente o auxiliar: habilitar,
 * deshabilitar, eliminar (lógico) y restablecer la contraseña. La autorización
 * la decide `UsuarioPolicy` (actor administrador; nunca sobre el usuario
 * protegido ni sobre sí mismo), y cada acción queda en la bitácora.
 *
 * La eliminación y la deshabilitación son lógicas (cambian `estado_cuenta`, no
 * borran la fila) y cierran las sesiones del usuario, igual que la eliminación
 * lógica de auxiliares que ya existía. Como el administrador protegido no se
 * puede deshabilitar ni eliminar (Policy + triggers de BD), siempre queda al
 * menos un administrador activo.
 *
 * @changelog
 * - 2026-11-30  [T1]  feat: habilitar/deshabilitar, eliminar lógico y
 *   restablecer contraseña de usuarios desde el administrador.
 *
 * @see  App\Policies\UsuarioPolicy
 * @see  App\Services\Bitacora\RegistrarBitacoraService
 */

namespace App\Services\Usuario;

use App\Enums\EstadoCuenta;
use App\Models\Usuario;
use App\Services\Bitacora\RegistrarBitacoraService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class GestionarUsuarioService
{
    public function __construct(
        private readonly RegistrarBitacoraService $bitacora,
    ) {}

    /** Habilita una cuenta deshabilitada o eliminada: vuelve a `habilitada`. */
    public function habilitar(Usuario $actor, Usuario $objetivo): void
    {
        Gate::forUser($actor)->authorize('administrarEstado', $objetivo);

        $objetivo->estado_cuenta = EstadoCuenta::Habilitada->value;
        $objetivo->save();

        $this->bitacora->registrar(
            RegistrarBitacoraService::USUARIO_HABILITADO,
            $actor,
            'usuario',
            $objetivo->id_usuario,
            "Cuenta habilitada: {$objetivo->nombre_usuario}.",
        );
    }

    /** Deshabilita una cuenta: no puede iniciar sesión hasta que se la habilite. */
    public function deshabilitar(Usuario $actor, Usuario $objetivo): void
    {
        Gate::forUser($actor)->authorize('administrarEstado', $objetivo);

        DB::transaction(function () use ($objetivo): void {
            $objetivo->estado_cuenta = EstadoCuenta::Deshabilitada->value;
            $objetivo->save();
            $this->cerrarSesiones((int) $objetivo->id_usuario);
        });

        $this->bitacora->registrar(
            RegistrarBitacoraService::USUARIO_DESHABILITADO,
            $actor,
            'usuario',
            $objetivo->id_usuario,
            "Cuenta deshabilitada: {$objetivo->nombre_usuario}.",
        );
    }

    /** Elimina de forma lógica una cuenta: `estado_cuenta = eliminada`. */
    public function eliminar(Usuario $actor, Usuario $objetivo): void
    {
        Gate::forUser($actor)->authorize('administrarEliminar', $objetivo);

        DB::transaction(function () use ($objetivo): void {
            $objetivo->estado_cuenta = EstadoCuenta::Eliminada->value;
            $objetivo->save();
            $this->cerrarSesiones((int) $objetivo->id_usuario);
        });

        $this->bitacora->registrar(
            RegistrarBitacoraService::USUARIO_ELIMINADO,
            $actor,
            'usuario',
            $objetivo->id_usuario,
            "Cuenta eliminada (lógico): {$objetivo->nombre_usuario}.",
        );
    }

    /**
     * Restablece la contraseña de una cuenta y devuelve la nueva en claro, para
     * que el administrador la entregue (no se envía por correo desde aquí).
     *
     * @return string Contraseña nueva en claro (mostrar una sola vez).
     */
    public function restablecerContrasena(Usuario $actor, Usuario $objetivo): string
    {
        Gate::forUser($actor)->authorize('administrarEstado', $objetivo);

        $nueva = $this->contrasenaAleatoria();
        $objetivo->password = Hash::make($nueva);
        $objetivo->save();

        $this->bitacora->registrar(
            RegistrarBitacoraService::CONTRASENA_RESTABLECIDA,
            $actor,
            'usuario',
            $objetivo->id_usuario,
            "Contraseña restablecida: {$objetivo->nombre_usuario}.",
        );

        return $nueva;
    }

    private function cerrarSesiones(int $idUsuario): void
    {
        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $idUsuario)->delete();
        }
    }

    /** Contraseña aleatoria fuerte (12+ con mayúscula, minúscula, número y símbolo). */
    private function contrasenaAleatoria(int $longitud = 14): string
    {
        $mayus = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $minus = 'abcdefghijkmnpqrstuvwxyz';
        $nums = '23456789';
        $simbolos = '!@#$%&*?-_+=';
        $todos = $mayus.$minus.$nums.$simbolos;
        $longitud = max(12, $longitud);

        $chars = [
            $mayus[random_int(0, strlen($mayus) - 1)],
            $minus[random_int(0, strlen($minus) - 1)],
            $nums[random_int(0, strlen($nums) - 1)],
            $simbolos[random_int(0, strlen($simbolos) - 1)],
        ];

        for ($i = count($chars); $i < $longitud; $i++) {
            $chars[] = $todos[random_int(0, strlen($todos) - 1)];
        }

        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }

        return implode('', $chars);
    }
}

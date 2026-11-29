<?php

/**
 * @file    CrearAdministradorService.php
 *
 * @author  T1 - Tech One SRL
 *
 * @created 2026-11-30
 *
 * @description
 * Alta del usuario administrador protegido del sistema. Es el primer usuario
 * del panel de administración y es **inborrable**: nace con `es_protegido = true`
 * y con el rol administrador, en estado `habilitada`.
 *
 * Por diseño el administrador tiene **solo usuario y contraseña**: `cod_sis` y
 * `nombre_usuario` guardan el mismo identificador (p. ej. `admin`), `correo`
 * queda en NULL y no se guardan nombre ni apellido (la columna `apellido` es
 * NOT NULL en el esquema, así que se deja en cadena vacía). Más adelante se le
 * podrá agregar un correo desde su perfil sin perder la protección.
 *
 * La contraseña llega en claro desde quien llama (el comando `admin:crear`, que
 * la genera al azar y la muestra una sola vez) y se guarda con hash. Nunca se
 * escribe la contraseña en archivos, seeders ni logs.
 *
 * Es idempotente a nivel de identificador: si ya existe un usuario con ese
 * identificador se devuelve sin volver a crearlo (el comando decide si
 * restablece la contraseña).
 *
 * @changelog
 * - 2026-11-30  [T1]  feat: creación inicial (administrador protegido).
 *
 * @see  App\Console\Commands\CrearAdministradorCommand
 * @see  App\Models\Rol
 */

namespace App\Services\Usuario;

use App\Enums\EstadoCuenta;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class CrearAdministradorService
{
    /**
     * Crea el administrador protegido con ese identificador y contraseña.
     *
     * @param  string  $identificador  Usuario de acceso (va a `cod_sis` y `nombre_usuario`).
     * @param  string  $contrasenaEnClaro  Contraseña ya generada por quien llama.
     * @return Usuario El administrador recién creado.
     *
     * @throws RuntimeException Si el identificador ya está en uso.
     */
    public function crear(string $identificador, string $contrasenaEnClaro): Usuario
    {
        $identificador = trim($identificador);

        if ($identificador === '') {
            throw new RuntimeException('El usuario del administrador no puede estar vacío.');
        }

        if ($this->existeIdentificador($identificador)) {
            throw new RuntimeException("El usuario \"{$identificador}\" ya está en uso. Elige otro.");
        }

        return DB::transaction(function () use ($identificador, $contrasenaEnClaro): Usuario {
            // Serializa el alta para que el max(id)+1 no corra contra otra alta.
            DB::statement('LOCK TABLE usuario IN SHARE ROW EXCLUSIVE MODE');

            $id = ((int) Usuario::query()->max('id_usuario')) + 1;

            $usuario = new Usuario;
            $usuario->id_usuario = $id;
            $usuario->cod_sis = $identificador;
            $usuario->nombre_usuario = $identificador;
            $usuario->correo = null;
            $usuario->nombre = null;
            // `apellido` es NOT NULL en el esquema; el admin no tiene apellido.
            $usuario->apellido = '';
            $usuario->password = Hash::make($contrasenaEnClaro);
            $usuario->estado_cuenta = EstadoCuenta::Habilitada->value;
            $usuario->es_protegido = true;
            $usuario->fecha_creacion = now();
            $usuario->save();

            DB::table('rol_usuario')->insertOrIgnore([
                'id_usuario' => $usuario->id_usuario,
                'id_rol' => $this->idRolAdministrador(),
            ]);

            return $usuario;
        });
    }

    /** Busca el administrador protegido existente, o null si todavía no hay. */
    public function administradorProtegido(): ?Usuario
    {
        return Usuario::query()
            ->where('es_protegido', true)
            ->whereHas('roles', fn ($q) => $q->where('nombre_rol', Rol::NOMBRE_ADMINISTRADOR))
            ->first();
    }

    /** Si ya hay un usuario (de cualquier rol) con ese identificador. */
    public function existeIdentificador(string $identificador): bool
    {
        $identificador = trim($identificador);

        return Usuario::query()
            ->whereRaw('lower(btrim(nombre_usuario)) = lower(btrim(?))', [$identificador])
            ->orWhere('cod_sis', $identificador)
            ->exists();
    }

    private function idRolAdministrador(): int
    {
        $id = Rol::query()->where('nombre_rol', Rol::NOMBRE_ADMINISTRADOR)->value('id_rol');

        if ($id === null) {
            throw new RuntimeException('Falta el rol administrador. Corre las migraciones primero.');
        }

        return (int) $id;
    }
}

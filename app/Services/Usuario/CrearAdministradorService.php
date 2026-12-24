<?php

/**
 * @file    CrearAdministradorService.php
 *
 * @author  T1 - Tech One SRL
 *
 * @updated 2026-12-08
 *
 * Crea el administrador protegido con contraseña almacenada como hash.
 * El identificador se usa como código SIS y nombre de usuario.
 *
 * @changelog
 * - [T1] Alta del administrador protegido.
 * - 2026-12-08  [Valery D. Ortuno P]  fix: el correo es obligatorio en la
 *   base; el administrador (que no tiene correo) recibe uno de relleno,
 *   `sin-correo-{id}@usuarios.invalid`, como hace database/sql/006.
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
            // El administrador no tiene correo, pero la columna es obligatoria:
            // se usa el mismo relleno que database/sql/006.
            $usuario->correo = 'sin-correo-'.$id.'@usuarios.invalid';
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

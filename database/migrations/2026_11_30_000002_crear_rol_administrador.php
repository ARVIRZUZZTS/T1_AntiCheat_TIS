<?php

/**
 * @file    2026_11_30_000002_crear_rol_administrador.php
 *
 * @author  T1 - Tech One SRL
 *
 * @created 2026-11-30
 *
 * @description
 * Inserta la fila del rol administrador en la tabla `rol` (`id_rol = 3`,
 * `nombre_rol = 'administrador'`). Va en una migración separada de la que
 * agrega el valor al enum `roles`, porque PostgreSQL no deja usar un valor de
 * enum recién agregado dentro de la misma transacción.
 *
 * Idempotente (`insertOrIgnore`): no choca si la fila ya existe.
 *
 * @changelog
 * - 2026-11-30  [T1]  feat: fila del rol administrador en `rol`.
 *
 * @see  Rol
 * @see  database/migrations/2026_11_30_000001_agregar_valor_administrador_a_enum_roles.php
 */

use App\Models\Rol;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const ID_ROL_ADMINISTRADOR = 3;

    public function up(): void
    {
        if (! Schema::hasTable('rol')) {
            return;
        }

        DB::table('rol')->insertOrIgnore([
            'id_rol' => self::ID_ROL_ADMINISTRADOR,
            'nombre_rol' => Rol::NOMBRE_ADMINISTRADOR,
        ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('rol')) {
            return;
        }

        // Solo se borra si ningún usuario lo tiene asignado, para no romper FKs.
        $enUso = DB::table('rol_usuario')->where('id_rol', self::ID_ROL_ADMINISTRADOR)->exists();

        if (! $enUso) {
            DB::table('rol')->where('id_rol', self::ID_ROL_ADMINISTRADOR)->delete();
        }
    }
};

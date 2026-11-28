<?php

/**
 * @file    2026_11_30_000001_agregar_valor_administrador_a_enum_roles.php
 *
 * @author  T1 - Tech One SRL
 *
 * @created 2026-11-30
 *
 * @description
 * Agrega el valor `administrador` al enum `roles` (hoy `docente`, `auxiliar`),
 * para poder crear el rol y el usuario administrador del sistema.
 *
 * `ALTER TYPE ... ADD VALUE` no puede usar el valor nuevo en la MISMA
 * transacción en la que lo agrega (PostgreSQL). Por eso el valor se agrega aquí
 * y la fila de la tabla `rol` que lo usa se inserta en una migración aparte
 * (`2026_11_30_000002_crear_rol_administrador`), que corre en otra transacción.
 * Mismo patrón que `2026_10_17_171754_agregar_motivos_ingreso_a_enum_motivo`.
 *
 * Idempotente (`ADD VALUE IF NOT EXISTS`). Solo PostgreSQL, que es la base del
 * proyecto y la de las pruebas.
 *
 * @changelog
 * - 2026-11-30  [T1]  feat: valor `administrador` en el enum `roles`.
 *
 * @see  Rol
 */

use App\Models\Rol;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        if (! DB::selectOne("SELECT 1 FROM pg_type WHERE typname = 'roles' LIMIT 1")) {
            return;
        }

        DB::statement('ALTER TYPE roles ADD VALUE IF NOT EXISTS '.DB::getPdo()->quote('administrador'));
    }

    public function down(): void
    {
        // PostgreSQL no permite quitar valores de un ENUM sin recrearlo.
    }
};

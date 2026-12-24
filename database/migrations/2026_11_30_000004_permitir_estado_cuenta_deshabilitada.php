<?php

/**
 * @file    2026_11_30_000004_permitir_estado_cuenta_deshabilitada.php
 *
 * @author  T1 - Tech One SRL
 *
 * @created 2026-11-30
 *
 * @description
 * Agrega el estado `deshabilitada` a `usuario.estado_cuenta`: una cuenta que el
 * administrador deshabilita no puede iniciar sesión, pero (a diferencia de
 * `eliminada`) puede volver a `habilitada`. El CHECK se reescribe con los seis
 * estados. Idempotente (DROP IF EXISTS + ADD). Solo PostgreSQL.
 *
 * @changelog
 * - 2026-11-30  [T1]  feat: estado `deshabilitada` para habilitar/deshabilitar
 *   cuentas desde el administrador.
 *
 * @see  EstadoCuenta
 * @see  database/migrations/2026_11_27_000002_permitir_estado_cuenta_eliminada.php
 */

use App\Enums\EstadoCuenta;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql' || ! Schema::hasColumn('usuario', 'estado_cuenta')) {
            return;
        }

        DB::statement('ALTER TABLE usuario DROP CONSTRAINT IF EXISTS usuario_estado_cuenta_check');
        DB::statement("ALTER TABLE usuario ADD CONSTRAINT usuario_estado_cuenta_check
            CHECK (estado_cuenta IN ('pendiente', 'pendiente_correo', 'habilitada', 'rechazada', 'eliminada', 'deshabilitada'))");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql' || ! Schema::hasColumn('usuario', 'estado_cuenta')) {
            return;
        }

        if (DB::table('usuario')->where('estado_cuenta', 'deshabilitada')->exists()) {
            return;
        }

        DB::statement('ALTER TABLE usuario DROP CONSTRAINT IF EXISTS usuario_estado_cuenta_check');
        DB::statement("ALTER TABLE usuario ADD CONSTRAINT usuario_estado_cuenta_check
            CHECK (estado_cuenta IN ('pendiente', 'pendiente_correo', 'habilitada', 'rechazada', 'eliminada'))");
    }
};

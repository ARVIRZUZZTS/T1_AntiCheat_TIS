<?php

/**
 * @file    2026_11_30_000003_agregar_es_protegido_a_usuario.php
 *
 * @author  T1 - Tech One SRL
 *
 * @created 2026-11-30
 *
 * @description
 * Agrega `usuario.es_protegido` (boolean, por defecto false): marca al usuario
 * administrador inborrable del sistema. La protección se aplica en el servidor
 * (Policies/Services) y, como última línea de defensa, con triggers en la base:
 *
 *  - No se puede ELIMINAR (físicamente) una fila de `usuario` protegida.
 *  - No se puede ACTUALIZAR una fila protegida para quitarle la protección
 *    (`es_protegido = false`) ni para dejarla en un `estado_cuenta` distinto de
 *    `habilitada` (no se la puede deshabilitar, eliminar lógicamente, etc.).
 *  - No se puede BORRAR su fila en `rol_usuario` (no se le puede quitar el rol).
 *
 * Como el administrador protegido no se puede eliminar ni deshabilitar ni
 * perder el rol, siempre queda al menos un administrador activo: el protegido.
 *
 * Idempotente. Solo PostgreSQL (base del proyecto y de las pruebas).
 *
 * @changelog
 * - 2026-11-30  [T1]  feat: columna `es_protegido` y triggers de protección.
 *
 * @see  UsuarioPolicy
 * @see  CrearAdministradorService
 */

use App\Policies\UsuarioPolicy;
use App\Services\Usuario\CrearAdministradorService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usuario', function (Blueprint $tabla): void {
            if (! Schema::hasColumn('usuario', 'es_protegido')) {
                $tabla->boolean('es_protegido')->default(false);
            }
        });

        DB::table('usuario')->whereNull('es_protegido')->update(['es_protegido' => false]);

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $this->crearTriggers();
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP TRIGGER IF EXISTS usuario_proteger_trigger ON usuario');
            DB::statement('DROP TRIGGER IF EXISTS rol_usuario_proteger_trigger ON rol_usuario');
            DB::statement('DROP FUNCTION IF EXISTS usuario_proteger()');
            DB::statement('DROP FUNCTION IF EXISTS rol_usuario_proteger()');
        }

        Schema::table('usuario', function (Blueprint $tabla): void {
            if (Schema::hasColumn('usuario', 'es_protegido')) {
                $tabla->dropColumn('es_protegido');
            }
        });
    }

    private function crearTriggers(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION usuario_proteger() RETURNS trigger AS $$
            BEGIN
                IF OLD.es_protegido THEN
                    IF TG_OP = 'DELETE' THEN
                        RAISE EXCEPTION 'No se puede eliminar al usuario administrador protegido.';
                    END IF;

                    IF NEW.es_protegido IS DISTINCT FROM TRUE THEN
                        RAISE EXCEPTION 'No se puede quitar la proteccion al usuario administrador protegido.';
                    END IF;

                    IF NEW.estado_cuenta IS DISTINCT FROM 'habilitada' THEN
                        RAISE EXCEPTION 'No se puede deshabilitar ni eliminar al usuario administrador protegido.';
                    END IF;
                END IF;

                IF TG_OP = 'DELETE' THEN
                    RETURN OLD;
                END IF;

                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;
        SQL);

        DB::statement('DROP TRIGGER IF EXISTS usuario_proteger_trigger ON usuario');
        DB::statement(<<<'SQL'
            CREATE TRIGGER usuario_proteger_trigger
            BEFORE UPDATE OR DELETE ON usuario
            FOR EACH ROW EXECUTE FUNCTION usuario_proteger();
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION rol_usuario_proteger() RETURNS trigger AS $$
            BEGIN
                IF EXISTS (SELECT 1 FROM usuario WHERE id_usuario = OLD.id_usuario AND es_protegido) THEN
                    RAISE EXCEPTION 'No se puede quitar el rol al usuario administrador protegido.';
                END IF;

                RETURN OLD;
            END;
            $$ LANGUAGE plpgsql;
        SQL);

        DB::statement('DROP TRIGGER IF EXISTS rol_usuario_proteger_trigger ON rol_usuario');
        DB::statement(<<<'SQL'
            CREATE TRIGGER rol_usuario_proteger_trigger
            BEFORE DELETE ON rol_usuario
            FOR EACH ROW EXECUTE FUNCTION rol_usuario_proteger();
        SQL);
    }
};

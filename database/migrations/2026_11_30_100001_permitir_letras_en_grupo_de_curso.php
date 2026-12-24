<?php

/**
 * @file    2026_11_30_100001_permitir_letras_en_grupo_de_curso.php
 *
 * @author  Valery D. Ortuno P <valerydariana98@gmail.com>
 *
 * @created 2026-11-30
 *
 * @description
 * En la universidad hay grupos con letras ("JJ", "1A"), así que
 * `curso.numero_grupo` pasa de entero (1 a 10) a texto: letras mayúsculas y
 * números, de 1 a 4 caracteres. Los grupos que ya existen (1, 2, ...) se
 * convierten a texto sin cambiar. Se reemplaza el CHECK de 1 a 10 por uno de
 * letras y números. Idempotente. Solo PostgreSQL.
 *
 * `down()` vuelve a entero solo si todos los grupos son números del 1 al 10;
 * si hay alguno con letras, no hace nada (se perderían).
 *
 * @changelog
 * - 2026-11-30  [Valery D. Ortuno P]  feat: creación inicial.
 *
 * @see  database/migrations/2026_11_28_000002_agregar_materia_y_grupo_a_curso.php
 * @see  App\Support\Validadores::reglaGrupo()
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql' || ! Schema::hasColumn('curso', 'numero_grupo')) {
            return;
        }

        DB::statement('ALTER TABLE curso DROP CONSTRAINT IF EXISTS curso_numero_grupo_check');
        DB::statement('ALTER TABLE curso ALTER COLUMN numero_grupo TYPE varchar(4) USING numero_grupo::text');
        DB::statement("ALTER TABLE curso ADD CONSTRAINT curso_numero_grupo_check
            CHECK (numero_grupo IS NULL OR numero_grupo ~ '^[A-Z0-9]{1,4}$')");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql' || ! Schema::hasColumn('curso', 'numero_grupo')) {
            return;
        }

        $conLetras = DB::table('curso')
            ->whereNotNull('numero_grupo')
            ->whereRaw("numero_grupo !~ '^([1-9]|10)$'")
            ->exists();

        if ($conLetras) {
            return;
        }

        DB::statement('ALTER TABLE curso DROP CONSTRAINT IF EXISTS curso_numero_grupo_check');
        DB::statement('ALTER TABLE curso ALTER COLUMN numero_grupo TYPE smallint USING numero_grupo::smallint');
        DB::statement('ALTER TABLE curso ADD CONSTRAINT curso_numero_grupo_check
            CHECK (numero_grupo IS NULL OR (numero_grupo >= 1 AND numero_grupo <= 10))');
    }
};

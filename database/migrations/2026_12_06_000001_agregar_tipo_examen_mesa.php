<?php

/**
 * @file    2026_12_06_000001_agregar_tipo_examen_mesa.php
 *
 * @description Agrega el tipo de examen `examen de mesa` al catálogo y recrea el
 * enum de PostgreSQL con los valores del catálogo, porque el nuevo valor se usa
 * en la misma transacción de la migración.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const TIPO_ENUM = 'tipo_examen_nombre';

    private const TABLA = 'tipo_examen';

    private const COLUMNA = 'nombre_tipo_examen';

    private const TIPO = 'examen de mesa';

    public function up(): void
    {
        $pgsql = DB::getDriverName() === 'pgsql';

        if ($pgsql) {
            $this->verificarUsoDelEnum();
            $this->columnaATexto();
        }

        $this->agregarAlCatalogo();

        if ($pgsql) {
            $this->recrearEnum();
            $this->columnaAEnum();
        }
    }

    public function down(): void
    {
        $id = $this->idDe(self::TIPO);

        if ($id !== null && DB::table('examen')->where('tipo_examen', $id)->exists()) {
            throw new RuntimeException('El tipo de examen de mesa está en uso y no se puede eliminar.');
        }

        $pgsql = DB::getDriverName() === 'pgsql';

        if ($pgsql) {
            $this->verificarUsoDelEnum();
            $this->columnaATexto();
        }

        if ($id !== null) {
            DB::table(self::TABLA)->where('id_tipo_examen', $id)->delete();
        }

        if ($pgsql) {
            $this->recrearEnum();
            $this->columnaAEnum();
        }
    }

    private function agregarAlCatalogo(): void
    {
        if ($this->idDe(self::TIPO) !== null) {
            return;
        }

        $siguiente = (int) (DB::table(self::TABLA)->max('id_tipo_examen') ?? 0) + 1;

        DB::table(self::TABLA)->insert([
            'id_tipo_examen' => $siguiente,
            self::COLUMNA => self::TIPO,
        ]);
    }

    private function idDe(string $nombre): ?int
    {
        $id = DB::table(self::TABLA)->where(self::COLUMNA, $nombre)->value('id_tipo_examen');

        return $id === null ? null : (int) $id;
    }

    private function verificarUsoDelEnum(): void
    {
        $columnas = DB::select(
            'SELECT c.relname AS tabla, a.attname AS columna
               FROM pg_attribute a
               JOIN pg_class c ON c.oid = a.attrelid
               JOIN pg_namespace n ON n.oid = c.relnamespace
               JOIN pg_type t ON t.oid = a.atttypid
               JOIN pg_namespace tn ON tn.oid = t.typnamespace
              WHERE tn.nspname = ? AND t.typname = ? AND a.attnum > 0 AND NOT a.attisdropped',
            ['public', self::TIPO_ENUM]
        );

        $enUso = array_map(
            fn (object $columna): array => [(string) $columna->tabla, (string) $columna->columna],
            $columnas
        );

        if ($enUso !== [[self::TABLA, self::COLUMNA]]) {
            throw new RuntimeException(sprintf(
                'El enum %s también lo usa %s. Revisar a mano antes de recrearlo.',
                self::TIPO_ENUM,
                json_encode($enUso, JSON_UNESCAPED_UNICODE)
            ));
        }
    }

    private function columnaATexto(): void
    {
        DB::statement(
            'ALTER TABLE '.self::TABLA.' ALTER COLUMN '.self::COLUMNA
            .' TYPE text USING '.self::COLUMNA.'::text'
        );
    }

    private function recrearEnum(): void
    {
        $valores = DB::table(self::TABLA)->orderBy('id_tipo_examen')->pluck(self::COLUMNA)
            ->map(fn (mixed $valor): string => "'".str_replace("'", "''", (string) $valor)."'")
            ->implode(', ');

        DB::statement('DROP TYPE IF EXISTS public.'.self::TIPO_ENUM);
        DB::statement('CREATE TYPE public.'.self::TIPO_ENUM.' AS ENUM ('.$valores.')');
    }

    private function columnaAEnum(): void
    {
        DB::statement(
            'ALTER TABLE '.self::TABLA.' ALTER COLUMN '.self::COLUMNA
            .' TYPE public.'.self::TIPO_ENUM.' USING '.self::COLUMNA.'::public.'.self::TIPO_ENUM
        );
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const ANTERIOR = 'evaluacion corriente';

    private const NUEVO = 'otro';

    private const ENUM = 'tipo_examen_nombre';

    private const TABLA = 'tipo_examen';

    private const COLUMNA = 'nombre_tipo_examen';

    public function up(): void
    {
        $this->renombrar(self::ANTERIOR, self::NUEVO);
    }

    public function down(): void
    {
        $this->renombrar(self::NUEVO, self::ANTERIOR);
    }

    private function renombrar(string $desde, string $hacia): void
    {
        $pgsql = DB::getDriverName() === 'pgsql';

        if ($pgsql) {
            $this->verificarUsoDelEnum();
            $this->columnaATexto();
        }

        $idDesde = $this->idDe($desde);
        $idHacia = $this->idDe($hacia);

        if ($idDesde !== null && $idHacia !== null && $idDesde !== $idHacia) {
            DB::table('examen')->where('tipo_examen', $idDesde)->update(['tipo_examen' => $idHacia]);
            DB::table(self::TABLA)->where('id_tipo_examen', $idDesde)->delete();
        } elseif ($idDesde !== null) {
            DB::table(self::TABLA)->where('id_tipo_examen', $idDesde)->update([self::COLUMNA => $hacia]);
        } elseif ($idHacia === null) {
            $siguiente = (int) (DB::table(self::TABLA)->max('id_tipo_examen') ?? 0) + 1;

            DB::table(self::TABLA)->insert([
                'id_tipo_examen' => $siguiente,
                self::COLUMNA => $hacia,
            ]);
        }

        if ($pgsql) {
            $this->recrearEnum();
            $this->columnaAEnum();
        }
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
            ['public', self::ENUM]
        );

        if ($columnas === []) {
            return;
        }

        $enUso = array_map(
            fn (object $columna): array => [(string) $columna->tabla, (string) $columna->columna],
            $columnas
        );

        if ($enUso !== [[self::TABLA, self::COLUMNA]]) {
            throw new RuntimeException(sprintf(
                'El enum %s también lo usa %s. Revisar a mano antes de recrearlo.',
                self::ENUM,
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

        if ($this->tipoExiste()) {
            DB::statement('DROP TYPE IF EXISTS public.'.self::ENUM);
        }

        DB::statement('CREATE TYPE public.'.self::ENUM.' AS ENUM ('.$valores.')');
    }

    private function tipoExiste(): bool
    {
        return DB::selectOne(
            'SELECT 1
               FROM pg_type t
               JOIN pg_namespace n ON n.oid = t.typnamespace
              WHERE n.nspname = ? AND t.typname = ?',
            ['public', self::ENUM]
        ) !== null;
    }

    private function columnaAEnum(): void
    {
        DB::statement(
            'ALTER TABLE '.self::TABLA.' ALTER COLUMN '.self::COLUMNA
            .' TYPE public.'.self::ENUM.' USING '.self::COLUMNA.'::public.'.self::ENUM
        );
    }
};

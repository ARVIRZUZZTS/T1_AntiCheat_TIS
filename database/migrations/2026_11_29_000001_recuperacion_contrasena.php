<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLA = 'codigo_verificacion';

    private const CHECK_ESTADO = 'codigo_verificacion_estado_check';

    private const INDICE_VIGENTE = 'codigo_verificacion_vigente_unico';

    public function up(): void
    {
        $this->hacerCorreoObligatorio();

        if (! Schema::hasTable(self::TABLA)) {
            Schema::create(self::TABLA, function (Blueprint $tabla): void {
                $tabla->increments('id_codigo');
                $tabla->integer('id_usuario');
                $tabla->char('codigo_hash', 64);
                $tabla->timestamp('fecha_emision');
                $tabla->timestamp('fecha_vencimiento');
                $tabla->string('estado', 20)->default('VIGENTE');
                $tabla->smallInteger('intentos_fallidos')->default(0);

                $tabla->index(['id_usuario', 'estado'], 'codigo_verificacion_usuario_estado_idx');
            });
        }

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $this->agregarCheckEstado();
        $this->agregarIndiceVigente();
        $this->agregarLlaveForanea();
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS '.self::INDICE_VIGENTE);
            DB::statement('ALTER TABLE '.self::TABLA.' DROP CONSTRAINT IF EXISTS codigo_verificacion_usuario_fk');
            DB::statement('ALTER TABLE '.self::TABLA.' DROP CONSTRAINT IF EXISTS '.self::CHECK_ESTADO);
            DB::statement('ALTER TABLE usuario ALTER COLUMN correo DROP NOT NULL');
        }

        Schema::dropIfExists(self::TABLA);
    }

    private function hacerCorreoObligatorio(): void
    {
        if (! Schema::hasColumn('usuario', 'correo')) {
            Schema::table('usuario', function (Blueprint $tabla): void {
                $tabla->string('correo', 254)->nullable()->unique('usuario_correo_unique');
            });
        }

        DB::statement(
            "UPDATE usuario SET correo = 'sin-correo-' || id_usuario || '@usuarios.invalid'"
            ." WHERE correo IS NULL OR btrim(correo) = ''"
        );

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE usuario ALTER COLUMN correo SET NOT NULL');
        }
    }

    private function agregarCheckEstado(): void
    {
        $existe = DB::selectOne(
            'SELECT 1 FROM pg_constraint WHERE conname = ? LIMIT 1',
            [self::CHECK_ESTADO]
        );

        if ($existe !== null) {
            return;
        }

        DB::statement(
            'ALTER TABLE '.self::TABLA.' ADD CONSTRAINT '.self::CHECK_ESTADO
            ." CHECK (estado IN ('VIGENTE', 'USADO', 'CADUCADO', 'INVALIDADO'))"
        );
    }

    private function agregarIndiceVigente(): void
    {
        DB::statement(
            'CREATE UNIQUE INDEX IF NOT EXISTS '.self::INDICE_VIGENTE
            .' ON '.self::TABLA.' (id_usuario) WHERE estado = \'VIGENTE\''
        );
    }

    private function agregarLlaveForanea(): void
    {
        $existe = DB::selectOne(
            'SELECT 1 FROM pg_constraint WHERE conname = ? LIMIT 1',
            ['codigo_verificacion_usuario_fk']
        );

        if ($existe !== null) {
            return;
        }

        DB::statement(
            'ALTER TABLE '.self::TABLA.' ADD CONSTRAINT codigo_verificacion_usuario_fk'
            .' FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario) ON DELETE CASCADE'
        );
    }
};

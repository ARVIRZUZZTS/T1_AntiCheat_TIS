<?php

/**
 * @file    2026_11_30_000005_crear_bitacora.php
 *
 * @author  T1 - Tech One SRL
 *
 * @created 2026-11-30
 *
 * @description
 * Tabla `bitacora`: registro de acciones importantes del sistema (quién, qué,
 * sobre qué, cuándo y desde qué IP). La consulta el administrador con lista,
 * búsqueda y filtros por usuario, acción y rango de fechas.
 *
 * Guarda el id del actor (FK a `usuario`, que queda en NULL si el usuario se
 * borra, con `ON DELETE SET NULL`) y además una copia de su nombre
 * (`actor_nombre`), para que el registro siga siendo legible aunque el usuario
 * cambie o desaparezca. Las acciones del sistema (sin usuario) van con actor en
 * NULL.
 *
 * Idempotente: solo crea la tabla si no existe.
 *
 * @changelog
 * - 2026-11-30  [T1]  feat: tabla de bitácora de acciones.
 *
 * @see  Bitacora
 * @see  RegistrarBitacoraService
 */

use App\Models\Bitacora;
use App\Services\Bitacora\RegistrarBitacoraService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('bitacora')) {
            return;
        }

        Schema::create('bitacora', function (Blueprint $tabla): void {
            $tabla->bigIncrements('id_bitacora');
            $tabla->integer('id_usuario')->nullable();
            $tabla->string('actor_nombre', 120)->nullable();
            $tabla->string('accion', 60);
            $tabla->string('entidad', 60)->nullable();
            $tabla->string('entidad_id', 120)->nullable();
            $tabla->string('descripcion', 255)->nullable();
            $tabla->string('ip', 45)->nullable();
            $tabla->timestamp('fecha')->useCurrent();

            $tabla->index('id_usuario');
            $tabla->index('accion');
            $tabla->index('fecha');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                'ALTER TABLE bitacora ADD CONSTRAINT bitacora_usuario_fk'
                .' FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario) ON DELETE SET NULL'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bitacora');
    }
};

<?php

/**
 * @file    2026_12_08_000001_confirmar_incidencias_registradas_por_docentes.php
 *
 * @author  Valery D. Ortuno P <valerydariana98@gmail.com>
 *
 * @created 2026-12-08
 *
 * @description
 * Hasta el 08/12 lo que un docente registraba desde Ingreso quedaba como
 * `sospechoso` (en revisión), cuando lo que registra un docente se confirma
 * directo (`tramposo`). El código ya está corregido; esta migración arregla
 * los registros que quedaron mal: pasa a `tramposo` las incidencias
 * `sospechoso` cuyo registrador es docente y borra los avisos "Posible
 * tramposo" ligados a ellas, que pedían revisar algo ya confirmado.
 * No genera avisos nuevos. Idempotente. Solo PostgreSQL.
 *
 * `down()` no hace nada: no se sabe cuáles estaban mal a propósito.
 *
 * @changelog
 * - 2026-12-08  [Valery D. Ortuno P]  feat: creación inicial.
 *
 * @see  App\Services\CentralRiesgo\RegistrarIncidenciaService
 * @see  database/sql/008_correcciones_finales.sql
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql' || ! Schema::hasTable('central_riesgo')) {
            return;
        }

        $ids = DB::table('central_riesgo as cr')
            ->where('cr.tipo_infraccion', 'sospechoso')
            ->whereExists(fn ($q) => $q->from('rol_usuario as ru')
                ->join('rol as r', 'r.id_rol', '=', 'ru.id_rol')
                ->whereColumn('ru.id_usuario', 'cr.id_registrador')
                ->where('r.nombre_rol', 'docente'))
            ->pluck('cr.id_registro')
            ->all();

        if ($ids === []) {
            return;
        }

        DB::table('notificacion_docente')
            ->whereIn('id_central_riesgo', $ids)
            ->where('tipo', 'posible_tramposo')
            ->delete();

        DB::table('central_riesgo')
            ->whereIn('id_registro', $ids)
            ->update(['tipo_infraccion' => 'tramposo']);
    }

    public function down(): void
    {
        // No se puede saber cuáles estaban como sospechoso a propósito.
    }
};

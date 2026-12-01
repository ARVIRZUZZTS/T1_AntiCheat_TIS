<?php

/**
 * @file    2026_11_30_100000_borrar_auxiliares_eliminados_sin_historial.php
 *
 * @author  Valery D. Ortuno P <valerydariana98@gmail.com>
 *
 * @created 2026-11-30
 *
 * @description
 * Eliminar auxiliar pasó de lógico (`estado_cuenta = 'eliminada'`) a
 * definitivo (borra la cuenta). Esta migración limpia las cuentas de auxiliar
 * que quedaron marcadas `eliminada` con la regla anterior, para que su correo,
 * SIS y carnet se puedan volver a usar.
 *
 * Solo borra auxiliares sin historial, con el mismo criterio de
 * EliminarAuxiliarService: sin asignaciones de curso o examen y sin ingresos,
 * incidencias o cambios de estudiantes registrados. Primero borra sus roles y
 * sesiones y después la cuenta. Si otra tabla todavía apunta a la cuenta, esa
 * cuenta se deja como está (cada una va en su propio savepoint). Las cuentas
 * eliminadas de otros roles no se tocan. Solo PostgreSQL.
 *
 * `down()` no hace nada: las cuentas borradas no se pueden recuperar.
 *
 * @changelog
 * - 2026-11-30  [Valery D. Ortuno P]  feat: creación inicial.
 *
 * @see  App\Services\Auxiliar\EliminarAuxiliarService
 */

use App\Enums\EstadoCuenta;
use App\Models\Rol;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql' || ! Schema::hasColumn('usuario', 'estado_cuenta')) {
            return;
        }

        $ids = DB::table('usuario as u')
            ->join('rol_usuario as ru', 'ru.id_usuario', '=', 'u.id_usuario')
            ->join('rol as r', 'r.id_rol', '=', 'ru.id_rol')
            ->where('r.nombre_rol', Rol::NOMBRE_AUXILIAR)
            ->where('u.estado_cuenta', EstadoCuenta::Eliminada->value)
            ->whereNotExists(fn ($q) => $q->from('auxiliar_curso')->whereColumn('id_auxiliar', 'u.id_usuario'))
            ->whereNotExists(fn ($q) => $q->from('auxiliar_examen')->whereColumn('id_auxiliar', 'u.id_usuario'))
            ->whereNotExists(fn ($q) => $q->from('registro_asistencia')->whereColumn('id_registrador', 'u.id_usuario'))
            ->whereNotExists(fn ($q) => $q->from('central_riesgo')->whereColumn('id_registrador', 'u.id_usuario'))
            ->whereNotExists(fn ($q) => $q->from('estudiante_examen')->whereColumn('modificado_por', 'u.id_usuario'))
            ->distinct()
            ->pluck('u.id_usuario');

        foreach ($ids as $id) {
            try {
                DB::transaction(function () use ($id): void {
                    DB::table('rol_usuario')->where('id_usuario', $id)->delete();
                    if (Schema::hasTable('sessions')) {
                        DB::table('sessions')->where('user_id', $id)->delete();
                    }
                    DB::table('usuario')->where('id_usuario', $id)->delete();
                });
            } catch (QueryException) {
                // Otra tabla apunta a la cuenta: se deja como eliminada.
            }
        }
    }

    public function down(): void
    {
        // Las cuentas borradas no se pueden recuperar.
    }
};

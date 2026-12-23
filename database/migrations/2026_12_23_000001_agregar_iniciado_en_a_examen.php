<?php

/**
 * @file    2026_12_23_000001_agregar_iniciado_en_a_examen.php
 *
 * @author  Equipo T1
 *
 * @created 2026-12-23
 *
 * @description Agrega `iniciado_en` a `examen`: el momento en que un docente
 * presionó «Iniciar examen» en el monitor en vivo. El cronómetro de tiempo
 * efectivo del título cuenta desde esa columna; NULL significa que el examen
 * todavía no se inició.
 *
 * Solo informativa: no cambia la ventana programada del examen (apertura,
 * inicio y fin siguen siendo `fecha` + `hora_inicio` + `duracion`). Se guarda
 * desde el servidor para que todos los monitores del examen compartido vean
 * el mismo reloj.
 *
 * Columna nullable e idempotente (guarda `hasColumn`); solo PostgreSQL
 * (Supabase). `down()` la elimina: el cronómetro deja de verse y el botón
 * vuelve a aparecer mientras el examen esté en su ventana.
 *
 * @changelog
 * - 2026-12-23  [OchoaCesar]  feat: columna `iniciado_en` en `examen` para el
 *   botón «Iniciar examen» y el cronómetro de tiempo efectivo del monitor.
 *
 * @see  MonitorEnVivo::iniciarExamen()
 */

use App\Livewire\Monitoreo\MonitorEnVivo;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql' || Schema::hasColumn('examen', 'iniciado_en')) {
            return;
        }

        Schema::table('examen', function (Blueprint $tabla): void {
            $tabla->timestamp('iniciado_en')->nullable();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql' && Schema::hasColumn('examen', 'iniciado_en')) {
            Schema::table('examen', function (Blueprint $tabla): void {
                $tabla->dropColumn('iniciado_en');
            });
        }
    }
};

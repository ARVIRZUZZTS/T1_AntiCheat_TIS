<?php

/**
 * @file    PlanificacionRespaldo.php
 *
 * @author  T1 - Tech One SRL
 *
 * @created 2026-11-22
 *
 * @updated 2026-11-30
 *
 * @description
 * Constantes de calendario del respaldo automático de la base de datos (HU 33).
 * El Scheduler dispara el comando una vez al mes: el día `DIA_MES` a la hora
 * `HORA`, en la zona `ZONA`. Además, el administrador puede generar un respaldo
 * manual en cualquier momento desde su panel (no depende de este calendario).
 *
 * @see  App\Services\Backup\RespaldarBaseDatosService
 *
 * @changelog
 * - 2026-11-22  [T1]  feat: regla quincenal del respaldo automático (#HU33).
 * - 2026-11-30  [T1]  refactor: el respaldo automático pasa a ser MENSUAL (día 1);
 *   se retira la lógica quincenal (`esElegible`) porque ya no se usa.
 */

namespace App\Services\Backup;

class PlanificacionRespaldo
{
    /** Zona horaria en la que corre el respaldo. */
    public const ZONA = 'America/La_Paz';

    /** Hora del día (24h) en que corre el respaldo automático. */
    public const HORA = '08:20';

    /** Día del mes en que corre el respaldo automático mensual. */
    public const DIA_MES = 1;
}

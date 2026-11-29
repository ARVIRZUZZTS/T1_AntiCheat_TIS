<?php

use App\Services\Backup\PlanificacionRespaldo;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

/*
|--------------------------------------------------------------------------
| Respaldo de la base de datos (HU 33) — MENSUAL + MANUAL
|--------------------------------------------------------------------------
|
| El respaldo automático corre una vez al mes (día `DIA_MES` a las `HORA`, zona
| `ZONA`). Además, el administrador puede generar uno a mano cuando quiera desde
| su panel ("Crear backup", sección Backups), que reutiliza el mismo servicio de
| respaldo. Los dos conviven: el mensual no quita el botón manual.
|
*/

Schedule::command('db:respaldar-automatico')
    ->monthlyOn(PlanificacionRespaldo::DIA_MES, PlanificacionRespaldo::HORA)
    ->timezone(PlanificacionRespaldo::ZONA);

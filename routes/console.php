<?php

use App\Services\Backup\PlanificacionRespaldo;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

/*
|--------------------------------------------------------------------------
| Respaldo de la base de datos (HU 33) — AHORA MANUAL
|--------------------------------------------------------------------------
|
| La programación automática quincenal quedó DESACTIVADA: el respaldo ya no es
| automático, lo ejecuta el administrador a mano desde su panel ("Crear
| backup", sección Backups), que reutiliza el mismo servicio de respaldo. Se
| conserva aquí comentada por si se quisiera reactivar.
|
| Schedule::command('db:respaldar-automatico')
|     ->weeklyOn(PlanificacionRespaldo::DIA_SEMANA, PlanificacionRespaldo::HORA)
|     ->timezone(PlanificacionRespaldo::ZONA)
|     ->when(fn (): bool => (new PlanificacionRespaldo)->esElegible(CarbonImmutable::now(PlanificacionRespaldo::ZONA)));
*/

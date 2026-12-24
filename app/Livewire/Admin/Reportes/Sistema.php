<?php

/**
 * @file    Sistema.php
 *
 * @author  T1 - Tech One SRL
 *
 * @created 2026-11-30
 *
 * @description
 * Reporte "Sistema" del administrador (solo lectura): métricas de
 * funcionamiento — usuarios por rol y por estado, totales de
 * cursos/exámenes/estudiantes, últimos backups y actividad de la bitácora.
 *
 * @changelog
 * - 2026-11-30  [T1]  feat: creación inicial.
 *
 * @see  App\Services\Reporte\ReportesAdminService
 */

namespace App\Livewire\Admin\Reportes;

use App\Services\Reporte\ReportesAdminService;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Sistema extends Component
{
    public function render(): View
    {
        return view('livewire.admin.reportes.sistema', [
            'metricas' => app(ReportesAdminService::class)->metricasSistema(),
        ])->extends('layouts.app');
    }
}

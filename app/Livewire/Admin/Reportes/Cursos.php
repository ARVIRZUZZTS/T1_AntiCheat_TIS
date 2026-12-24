<?php

/**
 * @file    Cursos.php
 *
 * @author  T1 - Tech One SRL
 *
 * @created 2026-11-30
 *
 * @description
 * Reporte "Cursos" del administrador (solo lectura): tabla paginada de cursos
 * con su docente, estado, cantidad de alumnos y de exámenes.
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
use Livewire\WithPagination;

class Cursos extends Component
{
    use WithPagination;

    public function render(): View
    {
        return view('livewire.admin.reportes.cursos', [
            'cursos' => app(ReportesAdminService::class)->cursosQuery()->paginate(15),
        ])->extends('layouts.app');
    }
}

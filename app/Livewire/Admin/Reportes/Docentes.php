<?php

/**
 * @file    Docentes.php
 *
 * @author  T1 - Tech One SRL
 *
 * @created 2026-11-30
 *
 * @description
 * Reporte "Docentes" del administrador (solo lectura): tabla paginada de
 * docentes con su estado, cuántos cursos tienen y cuántos alumnos distintos.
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

class Docentes extends Component
{
    use WithPagination;

    public function render(): View
    {
        return view('livewire.admin.reportes.docentes', [
            'docentes' => app(ReportesAdminService::class)->docentesQuery()->paginate(15),
        ])->extends('layouts.app');
    }
}

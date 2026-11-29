<?php

/**
 * @file    Bitacora.php
 *
 * @author  T1 - Tech One SRL
 *
 * @created 2026-11-30
 *
 * @description
 * Sección "Bitácora" del administrador: lista de acciones registradas (quién,
 * qué, sobre qué, cuándo y desde qué IP) con búsqueda por usuario, filtro por
 * acción y por rango de fechas, paginada. Solo lectura.
 *
 * @changelog
 * - 2026-11-30  [T1]  feat: creación inicial (lista con búsqueda y filtros).
 *
 * @see  App\Services\Bitacora\ListarBitacoraService
 */

namespace App\Livewire\Admin;

use App\Services\Bitacora\ListarBitacoraService;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class Bitacora extends Component
{
    use WithPagination;

    public string $usuario = '';

    public string $accion = '';

    public string $desde = '';

    public string $hasta = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function limpiar(): void
    {
        $this->reset(['usuario', 'accion', 'desde', 'hasta']);
        $this->resetPage();
    }

    public function render(): View
    {
        $servicio = app(ListarBitacoraService::class);

        $registros = $servicio->ejecutar([
            'usuario' => $this->usuario,
            'accion' => $this->accion,
            'desde' => $this->desde,
            'hasta' => $this->hasta,
        ]);

        return view('livewire.admin.bitacora', [
            'registros' => $registros,
            'acciones' => $servicio->accionesDisponibles(),
        ])->extends('layouts.app');
    }
}

<?php

/**
 * @file    Backups.php
 *
 * @author  T1 - Tech One SRL
 *
 * @created 2026-11-30
 *
 * @description
 * Sección "Backups" del administrador. El respaldo dejó de ser automático: con
 * el botón "Crear backup" el administrador genera uno a mano (reutiliza el
 * servicio de respaldo), y la tabla lista los respaldos existentes (fecha,
 * tamaño, quién lo hizo) con enlace de descarga. Cada backup queda en la
 * bitácora.
 *
 * @changelog
 * - 2026-11-30  [T1]  feat: creación inicial (crear backup manual, listar, descargar).
 *
 * @see  App\Services\Backup\GestionarRespaldosService
 */

namespace App\Livewire\Admin;

use App\Models\Usuario;
use App\Services\Backup\GestionarRespaldosService;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Throwable;

class Backups extends Component
{
    public string $mensaje = '';

    public string $error = '';

    public bool $generando = false;

    public function crear(): void
    {
        if ($this->generando) {
            return;
        }

        $this->generando = true;
        $this->mensaje = '';
        $this->error = '';

        $actor = auth()->user();
        abort_unless($actor instanceof Usuario, 401);

        try {
            $archivo = app(GestionarRespaldosService::class)->crear($actor);
            $this->mensaje = "Backup creado: {$archivo}.";
        } catch (Throwable $e) {
            report($e);
            $this->error = 'No se pudo crear el backup. Revisa el log del sistema.';
        } finally {
            $this->generando = false;
        }
    }

    public function render(): View
    {
        return view('livewire.admin.backups', [
            'respaldos' => app(GestionarRespaldosService::class)->listar(),
        ])->extends('layouts.app');
    }
}

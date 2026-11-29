<?php

/**
 * @file    ListarBitacoraService.php
 *
 * @author  T1 - Tech One SRL
 *
 * @created 2026-11-30
 *
 * @description
 * Consulta la bitácora para el administrador, con filtros por texto del usuario
 * (nombre guardado en el registro), acción y rango de fechas, paginada y
 * ordenada de la más reciente a la más antigua. Solo lectura.
 *
 * @changelog
 * - 2026-11-30  [T1]  feat: listado de la bitácora con filtros.
 *
 * @see  App\Livewire\Admin\Bitacora
 */

namespace App\Services\Bitacora;

use App\Models\Bitacora;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListarBitacoraService
{
    /**
     * @param  array{usuario?:string, accion?:string, desde?:string, hasta?:string}  $filtros
     * @return LengthAwarePaginator<int, Bitacora>
     */
    public function ejecutar(array $filtros, int $porPagina = 15): LengthAwarePaginator
    {
        $usuario = trim((string) ($filtros['usuario'] ?? ''));
        $accion = trim((string) ($filtros['accion'] ?? ''));
        $desde = trim((string) ($filtros['desde'] ?? ''));
        $hasta = trim((string) ($filtros['hasta'] ?? ''));

        return Bitacora::query()
            ->when($usuario !== '', fn ($q) => $q->whereRaw('lower(actor_nombre) like ?', ['%'.mb_strtolower($usuario).'%']))
            ->when($accion !== '', fn ($q) => $q->where('accion', $accion))
            ->when($desde !== '', fn ($q) => $q->whereDate('fecha', '>=', $desde))
            ->when($hasta !== '', fn ($q) => $q->whereDate('fecha', '<=', $hasta))
            ->orderByDesc('fecha')
            ->orderByDesc('id_bitacora')
            ->paginate($porPagina);
    }

    /**
     * Acciones distintas presentes en la bitácora, para el selector de filtro.
     *
     * @return list<string>
     */
    public function accionesDisponibles(): array
    {
        return Bitacora::query()->distinct()->orderBy('accion')->pluck('accion')->all();
    }
}

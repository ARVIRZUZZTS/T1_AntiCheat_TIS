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
 * - 2026-11-29  [T1]  feat: el selector de acciones muestra las acciones
 *   conocidas del sistema además de las ya presentes en la bitácora.
 * - 2026-11-30  [T1]  fix: el rango "desde/hasta" se interpreta como días de la
 *   hora local (Bolivia) y se convierte a UTC para comparar, porque la fecha se
 *   guarda en UTC; antes `whereDate` comparaba contra el UTC crudo y dejaba
 *   fuera registros en los bordes del día.
 *
 * @see  App\Livewire\Admin\Bitacora
 */

namespace App\Services\Bitacora;

use App\Models\Bitacora;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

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

        $desdeUtc = $this->inicioDelDiaUtc($desde);
        $hastaUtc = $this->finDelDiaUtc($hasta);

        return Bitacora::query()
            ->when($usuario !== '', fn ($q) => $q->whereRaw('lower(actor_nombre) like ?', ['%'.mb_strtolower($usuario).'%']))
            ->when($accion !== '', fn ($q) => $q->where('accion', $accion))
            ->when($desdeUtc !== null, fn ($q) => $q->where('fecha', '>=', $desdeUtc))
            ->when($hastaUtc !== null, fn ($q) => $q->where('fecha', '<=', $hastaUtc))
            ->orderByDesc('fecha')
            ->orderByDesc('id_bitacora')
            ->paginate($porPagina);
    }

    /**
     * Inicio del día (en hora local de Bolivia) convertido a UTC para comparar
     * contra la columna `fecha`, que se guarda en UTC. Devuelve null si no hay
     * filtro o la fecha no es válida.
     */
    private function inicioDelDiaUtc(string $fecha): ?string
    {
        if ($fecha === '') {
            return null;
        }

        try {
            return Carbon::parse($fecha, Bitacora::ZONA_LOCAL)->startOfDay()->utc()->toDateTimeString();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Fin del día (en hora local de Bolivia) convertido a UTC. Devuelve null si
     * no hay filtro o la fecha no es válida.
     */
    private function finDelDiaUtc(string $fecha): ?string
    {
        if ($fecha === '') {
            return null;
        }

        try {
            return Carbon::parse($fecha, Bitacora::ZONA_LOCAL)->endOfDay()->utc()->toDateTimeString();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Acciones para el selector de filtro: las conocidas del sistema (aparecen
     * siempre, aunque todavía no haya registros de ese tipo) unidas a las que ya
     * están presentes en la bitácora, sin repetidos y ordenadas.
     *
     * @return list<string>
     */
    public function accionesDisponibles(): array
    {
        $registradas = Bitacora::query()->distinct()->pluck('accion')->all();

        return collect(RegistrarBitacoraService::ACCIONES)
            ->merge($registradas)
            ->unique()
            ->sort()
            ->values()
            ->all();
    }
}

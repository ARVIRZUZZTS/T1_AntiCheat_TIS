<?php

/**
 * @file    ListarAmbientesService.php
 *
 * @author  Alex Candia <alex.leonar.candia@gmail.com>
 *
 * @updated 2026-11-19
 *
 * Publica el catálogo con términos normalizados para la búsqueda en el navegador.
 *
 * @changelog
 * - [Alex Candia] Catálogo de ambientes para el buscador.
 * - [T1, Valery D. Ortuno P] Actualización de referencias y del catálogo.
 */

namespace App\Services\Ambiente;

use App\Models\Ambiente;

class ListarAmbientesService
{
    /**
     * Ambientes del catálogo, ordenados por nombre, con su término de búsqueda.
     *
     * @return list<array{id: int, nombre: string, termino: string}>
     */
    public function ejecutar(): array
    {
        return Ambiente::query()
            ->orderBy('nombre_ambiente')
            ->get(['id_ambiente', 'nombre_ambiente'])
            ->map(fn (Ambiente $ambiente): array => [
                'id' => $ambiente->id_ambiente,
                'nombre' => $ambiente->nombre_ambiente,
                'termino' => mb_strtolower(trim($ambiente->nombre_ambiente)),
            ])
            ->values()
            ->all();
    }
}

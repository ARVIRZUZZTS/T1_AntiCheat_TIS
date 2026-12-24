<?php

/**
 * @file    ListarNormasService.php
 *
 * @author  Alex Candia <alex.leonar.candia@gmail.com>
 *
 * Lista el catálogo de normas para el formulario de examen.
 *
 * @changelog
 * - [Alex Candia] Listado inicial de normas.
 */

namespace App\Services\Norma;

use App\Models\Norma;

class ListarNormasService
{
    /**
     * Normas del catálogo, ordenadas por detalle.
     *
     * @return list<array{id: int, detalle: string}>
     */
    public function ejecutar(): array
    {
        return Norma::query()
            ->orderBy('detalle_norma')
            ->get(['id_norma', 'detalle_norma'])
            ->map(fn (Norma $norma): array => [
                'id' => $norma->id_norma,
                'detalle' => $norma->detalle_norma,
            ])
            ->values()
            ->all();
    }
}

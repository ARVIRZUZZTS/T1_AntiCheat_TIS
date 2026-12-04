<?php

/**
 * @file    ListarMaterialesService.php
 *
 * @author  Alex Candia <alex.leonar.candia@gmail.com>
 *
 * Lista el catálogo de materiales para el formulario de examen.
 *
 * @changelog
 * - [Alex Candia] Listado inicial de materiales.
 */

namespace App\Services\Material;

use App\Models\Material;

class ListarMaterialesService
{
    /**
     * Materiales del catálogo, ordenados por descripción.
     *
     * @return list<array{id: int, descripcion: string}>
     */
    public function ejecutar(): array
    {
        return Material::query()
            ->orderBy('descripcion')
            ->get(['id_material', 'descripcion'])
            ->map(fn (Material $material): array => [
                'id' => $material->id_material,
                'descripcion' => $material->descripcion,
            ])
            ->values()
            ->all();
    }
}

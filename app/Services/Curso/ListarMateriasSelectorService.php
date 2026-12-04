<?php

/**
 * @file    ListarMateriasSelectorService.php
 *
 * @author  Diego Tejerina <josediegotejerinamolina@gmail.com>
 *
 * Prepara el catálogo de materias para el selector, priorizando las del docente.
 *
 * @changelog
 * - [Diego Tejerina] Catálogo para el buscador de materias.
 */

namespace App\Services\Curso;

use App\Models\Materia;
use App\Services\Docente\DocenteMateriaService;

class ListarMateriasSelectorService
{
    public function __construct(
        private readonly DocenteMateriaService $docenteMaterias,
    ) {}

    /**
     * @param  int  $idDocente  Docente autenticado.
     * @return list<array{id: int, codigo: ?string, nombre: string, semestre: ?int, delDocente: bool}>
     */
    public function ejecutar(int $idDocente): array
    {
        $delDocente = $this->docenteMaterias->materiasDe($idDocente)->flip();

        return Materia::query()
            ->orderByRaw('semestre is null')
            ->orderBy('semestre')
            ->orderBy('nombre')
            ->get(['id_materia', 'codigo', 'nombre', 'semestre'])
            ->map(fn (Materia $materia): array => [
                'id' => (int) $materia->id_materia,
                'codigo' => $materia->codigo,
                'nombre' => (string) $materia->nombre,
                'semestre' => $materia->semestre !== null ? (int) $materia->semestre : null,
                'delDocente' => $delDocente->has((int) $materia->id_materia),
            ])
            ->sortBy(fn (array $m): string => ($m['delDocente'] ? '0' : '1')
                .' '.str_pad((string) ($m['semestre'] ?? 99), 2, '0', STR_PAD_LEFT)
                .' '.mb_strtolower($m['nombre']))
            ->values()
            ->all();
    }
}

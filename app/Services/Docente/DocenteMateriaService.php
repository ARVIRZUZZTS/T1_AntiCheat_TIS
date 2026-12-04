<?php

/**
 * @file    DocenteMateriaService.php
 *
 * @author  Diego Tejerina <josediegotejerinamolina@gmail.com>
 *
 * Gestiona la relación entre docentes y materias, sin límite por docente.
 *
 * @changelog
 * - [Diego Tejerina] Asociación de materias y eliminación del límite.
 */

namespace App\Services\Docente;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DocenteMateriaService
{
    /** Ids de las materias del docente. @return Collection<int, int> */
    public function materiasDe(int $idDocente): Collection
    {
        return DB::table('docente_materia')
            ->where('id_docente', $idDocente)
            ->pluck('id_materia')
            ->map(fn (mixed $id): int => (int) $id);
    }

    /** Si el docente ya tiene esa materia. */
    public function tiene(int $idDocente, int $idMateria): bool
    {
        return DB::table('docente_materia')
            ->where('id_docente', $idDocente)
            ->where('id_materia', $idMateria)
            ->exists();
    }

    /**
     * Agrega la materia al docente si aún no la tiene. Idempotente: si ya la
     * tiene, no hace nada. No hay tope de materias por docente.
     */
    public function agregar(int $idDocente, int $idMateria): void
    {
        DB::table('docente_materia')->insertOrIgnore([
            'id_docente' => $idDocente,
            'id_materia' => $idMateria,
        ]);
    }
}

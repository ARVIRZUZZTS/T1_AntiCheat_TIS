<?php

/**
 * @file    UpdateExamenRequest.php
 *
 * @author  Diego Tejerina <josediegotejerinamolina@gmail.com>
 *
 * @created 2026-11-07
 *
 * Reutiliza la validación de alta para editar un examen (HU-22).
 * La autorización y la regla de unicidad se adaptan al examen existente.
 *
 * @changelog
 * - [Diego Tejerina] Validación de edición de exámenes.
 */

namespace App\Http\Requests;

use App\Models\Examen;

class UpdateExamenRequest extends StoreExamenRequest
{
    /**
     * Editar un examen es solo para su creador (ExamenPolicy::editar). El rol
     * docente ya lo exige el middleware `docente` de la ruta.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('editar', $this->route('examen')) ?? false;
    }

    /**
     * La regla de unicidad del final / segunda instancia se evalua sobre los
     * cursos a los que ya pertenece el examen (su curso es de solo lectura), no
     * sobre un curso de la URL que esta ruta no tiene.
     *
     * @return list<int>
     */
    protected function cursosParaUnicoPorTipo(): array
    {
        $examen = $this->route('examen');

        if (! $examen instanceof Examen) {
            return [];
        }

        return $examen->cursos()
            ->pluck('curso.id_curso')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();
    }

    /**
     * El examen que se edita no cuenta como "ya existe": si no se excluye, un
     * final que se guarda sin cambiar el tipo chocaria consigo mismo.
     */
    protected function examenExcluidoDeUnicoPorTipo(): ?int
    {
        $examen = $this->route('examen');

        return $examen instanceof Examen ? (int) $examen->id_examen : null;
    }
}

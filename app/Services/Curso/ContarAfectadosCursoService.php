<?php

/**
 * @file    ContarAfectadosCursoService.php
 *
 * @author  Alex Candia
 *
 * Cuenta estudiantes y auxiliares afectados por la eliminación de un curso.
 * Los auxiliares se cuentan sin duplicados, incluyendo asignaciones dadas de baja.
 *
 * @changelog
 * - [Alex Candia] Conteo de personas afectadas.
 */

namespace App\Services\Curso;

use App\Models\Curso;
use Illuminate\Support\Facades\DB;

class ContarAfectadosCursoService
{
    /**
     * Cuenta auxiliares y estudiantes vinculados al curso.
     *
     * @param  Curso  $curso  Curso que se quiere eliminar.
     * @return array{auxiliares: int, estudiantes: int} Totales afectados.
     *
     * @author Alex Candia
     *
     * @since  2026-11-16
     */
    public function ejecutar(Curso $curso): array
    {
        return [
            'auxiliares' => (int) DB::table('auxiliar_curso')
                ->where('id_curso', $curso->id_curso)
                ->distinct()
                ->count('id_auxiliar'),
            'estudiantes' => (int) DB::table('estudiante_curso')
                ->where('id_curso', $curso->id_curso)
                ->count(),
        ];
    }
}

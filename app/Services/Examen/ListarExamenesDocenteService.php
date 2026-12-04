<?php

/**
 * @file    ListarExamenesDocenteService.php
 *
 * @author  Alex Candia <alex.leonar.candia@gmail.com>
 *
 * @updated 2026-11-24
 *
 * Lista exámenes de cursos propios del docente, incluidos los compartidos.
 *
 * @changelog
 * - [OchoaCesar] Exclusión de exámenes sin curso y conteo de incidencias.
 * - [Valery D. Ortuno P] Filtro por curso propio y consulta agrupada.
 */

namespace App\Services\Examen;

use App\Models\Examen;
use Carbon\Carbon;

class ListarExamenesDocenteService
{
    public function __construct(
        private readonly ListarExamenesCursoService $mapeador,
    ) {}

    /**
     * @return list<array<string, mixed>> Examenes ordenados por fecha y hora
     *                                    descendentes.
     */
    public function ejecutar(int $idDocente, ?Carbon $ahora = null): array
    {
        $ahora ??= Carbon::now();

        // Una sola consulta: los examenes que estan en un curso propio del
        // docente, sea anfitrion o invitado (un examen sin curso propio o
        // desvinculado de todos sus cursos no aparece).
        return collect($this->mapeador->listar($idDocente, null, $ahora))
            ->sortBy([
                ['fecha', 'desc'],
                ['hora_inicio', 'desc'],
                ['id', 'desc'],
            ])
            ->values()
            ->all();
    }
}

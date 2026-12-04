<?php

/**
 * @file    ListarAlertasService.php
 *
 * @author  David E. Chavez T. <virzuzz12345@gmail.com>
 *
 * @updated 2026-10-09
 *
 * Lista alertas de riesgo con estudiante, motivo, tipo y fecha.
 *
 * @changelog
 * - [David E. Chavez T.] Listado inicial de alertas.
 * - [T1] Adaptación de relaciones al esquema de incidencias.
 */

namespace App\Services\CentralRiesgo;

use App\Models\CentralRiesgo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ListarAlertasService
{
    /**
     * Lista las alertas de la central de riesgo.
     *
     * @return Collection<int, object{id_registro: int, estudiante_nombre: string, sis: string|null, detalle_motivo: string|null, tipo_infraccion: 'aula equivocada'|'pendiente'|'sospechoso'|'tramposo', fecha_registro: Carbon, registrador: string|null}&\stdClass> Colección de alertas con estudiante, motivo y severidad.
     */
    public function ejecutar(): Collection
    {
        return CentralRiesgo::query()
            ->with(['estudiante', 'registrador'])
            ->orderByDesc('fecha_registro')
            ->get()
            ->map(function (CentralRiesgo $alerta) {
                return (object) [
                    'id_registro' => $alerta->id_registro,
                    'estudiante_nombre' => $alerta->estudiante
                        ? trim($alerta->estudiante->nombre_estudiante.' '.$alerta->estudiante->apellido_estudiante)
                        : 'Desconocido',
                    'sis' => $alerta->estudiante?->sis_estudiante,
                    'detalle_motivo' => $alerta->detalle_motivo,
                    'tipo_infraccion' => $alerta->tipo_infraccion->value,
                    'fecha_registro' => $alerta->fecha_registro,
                    'registrador' => $alerta->registrador
                        ? trim($alerta->registrador->nombre_usuario.' '.$alerta->registrador->apellido)
                        : null,
                ];
            });
    }
}

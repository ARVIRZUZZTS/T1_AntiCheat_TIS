<?php

namespace App\Services\Reporte;

use App\Enums\Motivo;
use App\Models\CentralRiesgo;
use App\Services\CentralRiesgo\MotivosIncidencia;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GenerarReporteIngresosIlegalesService
{
    public function ejecutar(int $idExamen, ?int $idCurso = null): Collection
    {
        $query = CentralRiesgo::query()
            ->select('central_riesgo.*')
            // Una incidencia puede tener varios motivos: se muestran todos.
            ->tap(fn ($consulta) => MotivosIncidencia::seleccionar($consulta, 'motivos_texto'))
            ->with(['estudiante', 'examen.ambientes'])
            ->where('id_examen', $idExamen);

        if ($idCurso !== null) {
            $examenCompartido = DB::table('examen_curso')
                ->where('id_examen', $idExamen)
                ->count() > 1;

            $query->where(function ($q) use ($idCurso, $examenCompartido): void {
                $q->where('central_riesgo.id_curso', $idCurso)
                    ->orWhere(function ($legacy) use ($idCurso): void {
                        $legacy->whereNull('central_riesgo.id_curso')
                            ->whereExists(fn ($inscripcion) => $inscripcion
                                ->select(DB::raw('1'))
                                ->from('estudiante_examen as ee')
                                ->whereColumn('ee.id_estudiante_examen', 'central_riesgo.id_estudiante_examen')
                                ->where('ee.id_curso', $idCurso));
                    });

                if (! $examenCompartido) {
                    $q->orWhereNull('central_riesgo.id_curso');
                }
            });
        }

        return $query
            ->orderByDesc('fecha_registro')
            ->get()
            ->map(function (CentralRiesgo $incidencia): array {
                $estudiante = $incidencia->estudiante;
                $examen = $incidencia->examen;

                return [
                    'sis' => $incidencia->sis_estudiante,
                    'nombre' => $estudiante?->nombre_estudiante,
                    'apellido' => $estudiante?->apellido_estudiante,
                    'estudiante' => trim(($estudiante?->nombre_estudiante ?? '').' '.($estudiante?->apellido_estudiante ?? '')),
                    'carrera' => $estudiante?->carrera,
                    'aula' => $examen?->ambientes->first()?->nombre_ambiente,
                    'motivo' => Motivo::etiquetas($incidencia->getAttribute('motivos_texto')),
                    'tipo' => $incidencia->tipo_infraccion->etiqueta(),
                    'estado' => $incidencia->tipo_infraccion->estado(),
                    'fecha' => $incidencia->fecha_registro?->format('d/m/Y H:i'),
                    'detalle' => $incidencia->detalle_motivo,
                    'materia' => $incidencia->materia(),
                ];
            });
    }

    public function resumen(int $idExamen, ?int $idCurso = null): array
    {
        $filas = $this->ejecutar($idExamen, $idCurso);

        return [
            'total_intentos' => $filas->count(),
            'estudiantes_distintos' => $filas->pluck('sis')->unique()->count(),
        ];
    }
}

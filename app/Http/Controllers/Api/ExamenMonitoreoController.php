<?php

/**
 * @file    ExamenMonitoreoController.php
 *
 * @author  OchoaCesar <cesareduardonick@gmail.com>
 *
 * @updated 2026-10-10
 *
 * API del reporte de asistencia para el monitor de exámenes.
 *
 * @changelog
 * - [OchoaCesar] Controlador inicial de monitoreo.
 * - [Alex Candia] Inclusión de la hora final derivada en la respuesta.
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Examen;
use App\Models\Rol;
use App\Services\Monitoreo\GenerarReporteAsistenciaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ExamenMonitoreoController extends Controller
{
    public function asistencia(
        int $idExamen,
        Request $request,
        GenerarReporteAsistenciaService $servicio
    ): JsonResponse {
        $examenAutorizado = Examen::query()->findOrFail($idExamen);
        Gate::forUser($request->user())->authorize('monitorear', $examenAutorizado);

        $idDocente = (int) $request->user()->id_usuario;
        if ($request->user()->roles->contains('nombre_rol', Rol::NOMBRE_AUXILIAR)) {
            $idDocente = (int) DB::table('examen_curso as ec')
                ->join('auxiliar_curso as ac', 'ac.id_curso', '=', 'ec.id_curso')
                ->join('curso as c', 'c.id_curso', '=', 'ec.id_curso')
                ->where('ec.id_examen', $idExamen)
                ->where('ac.id_auxiliar', $request->user()->id_usuario)
                ->orderBy('c.id_curso')
                ->value('c.sis_doc');
        }

        $reporte = $servicio->ejecutar(
            $idExamen,
            idDocente: $idDocente,
            idCurso: $request->filled('curso') ? (int) $request->query('curso') : null,
        );
        $examen = $reporte['examen'];

        return response()->json([
            // `hora_fin` no es columna: la resuelve el accesor del modelo, así
            // que no se puede armar con `only()`, que solo devuelve atributos.
            'examen' => [
                'id_examen' => $examen->id_examen,
                'fecha' => $examen->fecha,
                'hora_inicio' => $examen->hora_inicio,
                'hora_fin' => $examen->hora_fin,
                'duracion' => $examen->duracion,
            ],
            'server_time' => now()->toDateTimeString(),
            'estudiantes' => $reporte['estudiantes'],
        ]);
    }
}

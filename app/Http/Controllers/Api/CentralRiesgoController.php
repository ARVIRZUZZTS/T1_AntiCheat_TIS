<?php

/**
 * @file    CentralRiesgoController.php
 *
 * @author  T1 - Tech One SRL
 *
 * API de incidencias confirmadas con búsqueda y filtro por alcance.
 *
 * @changelog
 * - [T1] Listado completo de incidencias confirmadas.
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CentralRiesgo\ListarIncidenciasTramposoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class CentralRiesgoController extends Controller
{
    public function index(
        Request $request,
        ListarIncidenciasTramposoService $servicio
    ): JsonResponse {
        $usuario = $request->query('usuario');
        $busqueda = $request->query('busqueda');

        try {
            $incidencias = $servicio->ejecutar(
                $usuario !== null && $usuario !== '' ? (int) $usuario : null,
                $request->query('alcance') ?: null,
                $busqueda ?: null,
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['mensaje' => $e->getMessage()], 422);
        }

        $sinResultados = $busqueda && $incidencias->isEmpty();

        return response()->json([
            'datos' => $incidencias->values(),
            'mensaje' => $sinResultados ? 'No se encontraron resultados para la búsqueda' : null,
        ]);
    }
}

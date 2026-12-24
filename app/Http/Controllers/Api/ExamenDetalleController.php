<?php

/**
 * @file    ExamenDetalleController.php
 *
 * @author  Valery D. Ortuno P <valerydariana98@gmail.com>
 *
 * API de detalle de examen; el servicio comprueba el acceso del usuario.
 *
 * @changelog
 * - [Valery D. Ortuno P] Consulta de detalle para la vista de exámenes.
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Examen\ObtenerDetalleExamenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExamenDetalleController extends Controller
{
    public function mostrar(Request $request, int $examen, ObtenerDetalleExamenService $servicio): JsonResponse
    {
        $datos = $servicio->ejecutar($examen, (int) $request->user()->id_usuario);
        abort_if($datos === null, 404);

        return response()->json(['datos' => $datos]);
    }
}

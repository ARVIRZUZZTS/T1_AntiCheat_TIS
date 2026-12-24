<?php

/**
 * @file    AmbienteController.php
 *
 * @author  Valery D. Ortuno P <valerydariana98@gmail.com>
 *
 * API para agregar ambientes desde el formulario de examen.
 *
 * @changelog
 * - [Valery D. Ortuno P] Alta de ambientes para exámenes.
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Ambiente\GestionarAmbientesService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AmbienteController extends Controller
{
    public function store(Request $request, GestionarAmbientesService $servicio): JsonResponse
    {
        return response()->json([
            'mensaje' => 'Ambiente agregado',
            'datos' => $servicio->crear($request->input('tipo'), $request->input('nombre')),
        ], 201);
    }
}

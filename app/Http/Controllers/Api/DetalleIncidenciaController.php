<?php

/**
 * @file    DetalleIncidenciaController.php
 *
 * @author  Alisson D. Alvarado <alvaradoalissondalet@gmail.com>
 *
 * API de detalle de incidencias; responde 404 si no existe el registro.
 *
 * @changelog
 * - [Alisson D. Alvarado] Consulta de detalle de incidencia.
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CentralRiesgo\ConsultarDetalleIncidenciaService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;


class DetalleIncidenciaController extends Controller
{
    /**
     * Detalle completo de una incidencia existente.
     *
     * @param  int  $idIncidencia  Identificador de la incidencia (`id_registro`).
     * @param  ConsultarDetalleIncidenciaService  $servicio  Lógica del detalle, compartida.
     * @return JsonResponse El detalle bajo la clave `datos`, igual que otras APIs.
     */
    public function index(int $idIncidencia, ConsultarDetalleIncidenciaService $servicio): JsonResponse
    {
        try {
            $detalle = $servicio->ejecutar($idIncidencia);
        } catch (ModelNotFoundException $error) {
            return response()->json(['mensaje' => 'La incidencia no existe.'], 404);
        }

        return response()->json([
            'datos' => $detalle,
            'mensaje' => 'Detalle de la incidencia obtenido correctamente.',
        ]);
    }
}

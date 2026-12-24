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
use App\Support\EvidenciaImagen;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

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

    /** Devuelve la evidencia de una incidencia como imagen inline desde la BD. */
    public function evidencia(int $idIncidencia): Response|JsonResponse
    {
        $consulta = DB::table('central_riesgo_evidencia')
            ->where('id_registro', $idIncidencia)
            ->select(['mime_type', 'nombre_archivo']);

        $esPostgres = DB::getDriverName() === 'pgsql';
        if ($esPostgres) {
            $consulta->selectRaw("encode(contenido, 'base64') as contenido_base64");
        } else {
            $consulta->addSelect('contenido');
        }

        $evidencia = $consulta->first();
        if ($evidencia === null) {
            return response()->json(['mensaje' => 'La incidencia no tiene evidencia.'], 404);
        }

        $mime = EvidenciaImagen::normalizarMime((string) $evidencia->mime_type);
        if ($mime === null) {
            return response()->json(['mensaje' => 'La incidencia no tiene evidencia.'], 404);
        }

        if ($esPostgres) {
            $contenido = EvidenciaImagen::decodificarBase64Postgres((string) $evidencia->contenido_base64);
        } else {
            $contenido = $evidencia->contenido;
            if (is_resource($contenido)) {
                $contenido = stream_get_contents($contenido);
            }
        }

        if ($contenido === false || ! is_string($contenido)) {
            return response()->json(['mensaje' => 'No se pudo leer la evidencia.'], 500);
        }

        if ($contenido === '') {
            return response()->json(['mensaje' => 'La incidencia no tiene evidencia.'], 404);
        }

        return response($contenido)
            ->header('Content-Type', $mime)
            ->header('Content-Disposition', 'inline')
            ->header('X-Content-Type-Options', 'nosniff')
            ->header('Cache-Control', 'private, no-store')
            ->header('Content-Length', (string) strlen($contenido));
    }
}

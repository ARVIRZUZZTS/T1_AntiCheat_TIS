<?php

/**
 * @file    AuxiliaresDocenteController.php
 *
 * @author  OchoaCesar <cesareduardonick@gmail.com>
 *
 * @updated 2026-11-24
 *
 * API de auxiliares y asignaciones del docente autenticado.
 *
 * @changelog
 * - [OchoaCesar] Consulta de auxiliares del docente.
 * - [Equipo T1] Estado derivado de asignaciones activas.
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Auxiliar\ListarAuxiliaresDocenteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Presenta la lista en un arreglo plano, listo para cualquier consumidor JSON. */
class AuxiliaresDocenteController extends Controller
{
    /**
     * @param  Request  $request  Sesión del docente autenticado.
     * @param  ListarAuxiliaresDocenteService  $servicio  Proyección al contrato de la lista.
     * @return JsonResponse Todas las cuentas de auxiliar con estado ACTIVO/INACTIVO.
     */
    public function index(Request $request, ListarAuxiliaresDocenteService $servicio): JsonResponse
    {
        $filas = $servicio->ejecutar((int) $request->user()->id_usuario);

        // El contrato del endpoint se mantiene en sus 6 campos historicos; los
        // campos extra de la lista (correo, carnet, examenes...) viven en la UI.
        $contrato = array_map(fn (array $fila): array => [
            'id' => $fila['id'],
            'nombre' => $fila['nombre'],
            'apellido' => $fila['apellido'],
            'codigoSis' => $fila['codigoSis'],
            'curso' => $fila['curso'],
            'estado' => $fila['estado'],
        ], $filas);

        return response()->json($contrato);
    }
}

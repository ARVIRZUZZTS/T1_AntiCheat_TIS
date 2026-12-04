<?php

/**
 * @file    NotificacionController.php
 *
 * @author  T1 - Tech One SRL
 *
 * @updated 2026-11-24
 *
 * API de notificaciones del usuario: listado, conteo, lectura y ocultado.
 *
 * @changelog
 * - [T1] API de notificaciones, conteo y lectura de avisos.
 * - [David E. Chavez T.] Documentación de avisos de central de riesgo.
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use App\Services\Notificacion\NotificacionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificacionController extends Controller
{
    /**
     * Notificaciones del usuario autenticado, más reciente primero.
     */
    public function index(Request $request, NotificacionService $servicio): JsonResponse
    {
        /** @var Usuario $usuario */
        $usuario = $request->user('web');

        return response()->json($servicio->listarPara($usuario)->values());
    }

    /**
     * Cantidad de avisos nuevos para el badge del sidebar.
     */
    public function conteo(Request $request, NotificacionService $servicio): JsonResponse
    {
        /** @var Usuario $usuario */
        $usuario = $request->user('web');

        return response()->json(['nuevas' => $servicio->contarNuevas($usuario)]);
    }

    /**
     * Marca como leídas todas las notificaciones nuevas del usuario.
     */
    public function marcarLeidas(Request $request, NotificacionService $servicio): JsonResponse
    {
        /** @var Usuario $usuario */
        $usuario = $request->user('web');

        return response()->json([
            'mensaje' => 'Notificaciones marcadas como leídas.',
            'cantidad' => $servicio->marcarTodasLeidas($usuario),
        ]);
    }

    /**
     * Oculta (soft) una notificación propia.
     */
    public function ocultar(int $idNotificacion, Request $request, NotificacionService $servicio): JsonResponse
    {
        /** @var Usuario $usuario */
        $usuario = $request->user('web');

        try {
            $servicio->ocultar($idNotificacion, $usuario);
        } catch (ModelNotFoundException) {
            return response()->json(['mensaje' => 'La notificación no existe.'], 404);
        } catch (AuthorizationException) {
            return response()->json(['mensaje' => 'No puede ocultar una notificación que no es suya.'], 403);
        }

        return response()->json(['mensaje' => 'Notificación ocultada correctamente.']);
    }
}

<?php

/**
 * @file    ExamenEdicionController.php
 *
 * @author  Alex Candia <alex.leonar.candia@gmail.com>
 *
 * @updated 2026-11-24
 *
 * API de consulta y edición de exámenes, restringida a su creador.
 *
 * @changelog
 * - [Equipo T1] Avisos de cambios y respuesta de errores de validación.
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateExamenRequest;
use App\Models\Examen;
use App\Models\Usuario;
use App\Services\Examen\ActualizarExamenService;
use App\Services\Examen\ObtenerExamenEdicionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ExamenEdicionController extends Controller
{
    public function mostrar(Examen $examen, ObtenerExamenEdicionService $servicio): JsonResponse
    {
        Gate::authorize('editar', $examen);

        return response()->json([
            'datos' => $servicio->ejecutar($examen),
        ]);
    }

    /**
     * Guarda los cambios del examen editado. La autorizacion (solo el creador)
     * y la validacion del formulario viven en UpdateExamenRequest; si fallan,
     * Laravel responde 403 o 422 y este metodo no llega a ejecutarse. El
     * servicio tambien puede rechazar el guardado (por ejemplo, un ambiente
     * ocupado): esa ValidationException se convierte en 422 para que el modal
     * muestre el error en el campo, igual que en el alta.
     */
    public function actualizar(
        UpdateExamenRequest $request,
        Examen $examen,
        ActualizarExamenService $actualizar,
        ObtenerExamenEdicionService $datos,
    ): JsonResponse {
        /** @var Usuario $editor */
        $editor = $request->user('web');

        try {
            $actualizar->ejecutar($examen, $request->validated(), $editor);
        } catch (ValidationException $error) {
            return response()->json([
                'message' => 'No se pudo guardar el examen.',
                'errors' => $error->errors(),
            ], 422);
        }

        return response()->json([
            'mensaje' => 'Examen actualizado con exito',
            'datos' => $datos->ejecutar($examen->refresh()),
        ]);
    }
}

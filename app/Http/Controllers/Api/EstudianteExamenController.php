<?php

/**
 * @file    EstudianteExamenController.php
 *
 * @author  Diego Tejerina <josediegotejerinamolina@gmail.com>
 *
 * API de estudiantes del curso con búsqueda y estado de habilitación.
 *
 * @changelog
 * - [T1] Controlador inicial de estudiantes del examen.
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Curso;
use App\Services\Examen\ListarEstudiantesCursoConEstadoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class EstudianteExamenController extends Controller
{
    public function index(
        int $idCurso,
        Request $request,
        ListarEstudiantesCursoConEstadoService $servicio,
    ): JsonResponse {
        Gate::forUser($request->user())->authorize('gestionar', Curso::query()->findOrFail($idCurso));

        try {
            $estudiantes = $servicio->ejecutar(
                $idCurso,
                $request->query('estado') ?: null,
                $request->query('busqueda') ?: null,
                max(1, (int) $request->query('pagina', 1)),
                max(1, min(50, (int) $request->query('por_pagina', 10)))
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['mensaje' => $e->getMessage()], 422);
        }

        $sinResultados = $request->query('busqueda') && $estudiantes->total() === 0;

        return response()->json([
            'datos' => $estudiantes->items(),
            'paginacion' => [
                'pagina' => $estudiantes->currentPage(),
                'por_pagina' => $estudiantes->perPage(),
                'total' => $estudiantes->total(),
                'ultima_pagina' => $estudiantes->lastPage(),
                'de' => $estudiantes->firstItem(),
                'a' => $estudiantes->lastItem(),
            ],
            'conteos' => $servicio->conteosPorEstado($idCurso),
            'mensaje' => $sinResultados ? 'No se encontraron resultados para la búsqueda' : null,
        ]);
    }
}

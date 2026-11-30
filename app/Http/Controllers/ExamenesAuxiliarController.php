<?php

/**
 * @file    ExamenesAuxiliarController.php
 *
 * @author  Valery D. Ortuno P <valerydariana98@gmail.com>
 *
 * @created 2026-11-28
 * @updated 2026-11-30
 *
 * @description
 * "Examenes > Ver examenes" del auxiliar con la misma vista que el docente
 * (pages.examenes + partials/examenes-lista): el selector trae solo sus
 * cursos activos con examenes y la lista sale de sus examenes asignados (los
 * de sus cursos y los sueltos). Es de solo consulta y solo para auxiliares.
 *
 *  - `index()`: la pagina, con las URLs del listado y del detalle del auxiliar.
 *  - `listar()`: JSON con el formato del listado del docente (?curso=ID acota).
 *  - `detalle()`: el detalle de solo lectura del examen, si esta asignado.
 *
 * @changelog
 * - 2026-11-28  [Valery D. Ortuno P]  feat: creacion inicial.
 * - 2026-11-30  [Valery D. Ortuno P]  feat: sin examenes asignados la lista
 *   muestra "No hay examenes disponibles.".
 *
 * @see  App\Services\Auxiliar\ListarExamenesAuxiliarService
 * @see  App\Services\Examen\ObtenerDetalleExamenService
 * @see  resources/views/partials/examenes-lista.blade.php
 */

namespace App\Http\Controllers;

use App\Models\Curso;
use App\Models\Rol;
use App\Services\Auxiliar\AccesoAuxiliarService;
use App\Services\Auxiliar\ListarExamenesAuxiliarService;
use App\Services\Examen\ObtenerDetalleExamenService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExamenesAuxiliarController extends Controller
{
    public function index(Request $request): View
    {
        $idAuxiliar = $this->idAuxiliar($request);

        // Sus cursos activos que tienen examenes, para el selector.
        $cursos = Curso::query()
            ->whereIn('id_curso', DB::table('auxiliar_curso')
                ->where('id_auxiliar', $idAuxiliar)
                ->where('estado', AccesoAuxiliarService::ESTADO_ACTIVO)
                ->select('id_curso'))
            ->whereExists(fn ($consulta) => $consulta->from('examen_curso')->whereColumn('examen_curso.id_curso', 'curso.id_curso'))
            ->orderBy('nombre_curso')
            ->get(['id_curso', 'nombre_curso']);

        return view('pages.examenes', [
            'cursos' => $cursos,
            'cursoInicial' => null,
            'urlListaGlobal' => route('api.auxiliar.examenes'),
            'urlListaCurso' => route('api.auxiliar.examenes', ['curso' => '__CURSO__']),
            'urlDetalle' => route('api.auxiliar.examenes.detalle', ['examen' => '__ID__']),
            'mensajeVacio' => 'No hay examenes disponibles.',
        ]);
    }

    public function listar(Request $request, ListarExamenesAuxiliarService $servicio): JsonResponse
    {
        $idCurso = $request->integer('curso');

        return response()->json([
            'datos' => $servicio->ejecutar($this->idAuxiliar($request), $idCurso > 0 ? $idCurso : null),
        ]);
    }

    public function detalle(Request $request, int $examen, ObtenerDetalleExamenService $servicio): JsonResponse
    {
        $datos = $servicio->ejecutar($examen, $this->idAuxiliar($request));
        abort_if($datos === null, 404);

        return response()->json(['datos' => $datos]);
    }

    /** Id del auxiliar autenticado; 403 para cualquier otro rol. */
    private function idAuxiliar(Request $request): int
    {
        abort_unless($request->user()?->roles->contains('nombre_rol', Rol::NOMBRE_AUXILIAR), 403);

        return (int) $request->user()->id_usuario;
    }
}

<?php

/**
 * @file    CursoController.php
 *
 * @author  Valery D. Ortuno P <valerydariana98@gmail.com>
 *
 * @created 2026-10-24
 *
 * @updated 2026-11-04
 * @updated 2026-11-15
 * @updated 2026-11-16
 * @updated 2026-11-19
 * @updated 2026-11-22
 *
 * @description
 * Controlador HTTP de la sección Cursos del docente: la lista de sus cursos,
 * el formulario de alta ("Crear curso"), el alta y la eliminación del curso,
 * la página "Eliminar curso" y la vista de un curso con sus estudiantes y
 * habilitaciones. Solo orquesta: los datos los resuelven los Services y la
 * pertenencia del curso la decide CursoPolicy.
 *
 * Reemplaza a las closures de `/materias` y `/materias/{curso}` que vivían
 * en routes/web.php.
 *
 * @changelog
 * - 2026-10-24  [Valery D. Ortuno P]  feat: creación inicial del controlador.
 * - 2026-10-24  [Valery D. Ortuno P]  feat: alta de curso con materia y grupo
 *   concatenados y su gestión con año; al guardar vuelve a la lista de cursos.
 * - 2026-11-04  [Valery D. Ortuno P]  fix: si el curso ya existe vuelve al
 *   formulario con el aviso (`curso`) y lo escrito.
 * - 2026-11-15  [Alex Candia]  feat: "Ver curso" se divide en verEstudiantes y
 *   habilitarEstudiantes; ambas páginas comparten selector de curso y muestran
 *   solo su sección.
 * - 2026-11-16  [Alex Candia]  feat: eliminación de un curso propio con el
 *   conteo previo de auxiliares y estudiantes afectados, y página con la lista
 *   de cursos para eliminar (sin modal de confirmación todavía).
 * - 2026-11-16  [Alex Candia]  feat: el borrado del curso elimina también sus
 *   exámenes con EliminarExamenCursoService.
 * - 2026-11-19  [Valery D. Ortuno P]  refactor: "Ver estudiantes" y
 *   "Habilitar estudiantes" ya no calculan los conteos del curso (las páginas
 *   no muestran las tarjetas); solo el detalle los sigue usando.
 * - 2026-11-22  [OchoaCesar]  refactor: los redirects de archivar/restaurar
 *   apuntan a la página única /cursos/archivar-restaurar (con la pestaña
 *   correspondiente); se retira restaurarLista() y su vista obsoleta
 *   pages/curso-restaurar (sin ruta).
 * - 2026-11-23  [OchoaCesar]  refactor: el redirect de restaurar ya no envía
 *   el parámetro pestana; la página muestra una sola lista de cursos.
 * - 2026-11-30  [Valery D. Ortuno P]  fix: "Eliminar curso" recibe los cursos
 *   con ingresos o incidencias, para avisar en la fila que no se pueden
 *   eliminar en vez de fallar al confirmar.
 * - 2026-11-30  [Valery D. Ortuno P]  fix: el selector de "Ver estudiantes" y
 *   "Habilitar estudiantes" solo ofrece cursos activos que tienen estudiantes.
 *
 * @see  App\Services\Curso\ContarAfectadosCursoService
 * @see  App\Services\Curso\EliminarCursoService
 * @see  App\Services\Curso\ListarCursosDocenteService
 * @see  App\Services\Curso\ListarGestionesService
 * @see  App\Services\Curso\RegistrarCursoService
 * @see  App\Services\Examen\EliminarExamenCursoService
 * @see  App\Services\Examen\ListarEstudiantesCursoConEstadoService
 * @see  App\Http\Requests\StoreCursoRequest
 * @see  App\Policies\CursoPolicy
 * @see  resources/views/pages/curso-eliminar.blade.php
 */

namespace App\Http\Controllers;

use App\Http\Requests\StoreCursoRequest;
use App\Models\Curso;
use App\Models\Usuario;
use App\Services\Curso\ArchivarCursoService;
use App\Services\Curso\ContarAfectadosCursoService;
use App\Services\Curso\EliminarCursoService;
use App\Services\Curso\ListarCursosDocenteService;
use App\Services\Curso\ListarGestionesService;
use App\Services\Curso\ListarMateriasSelectorService;
use App\Services\Curso\RegistrarCursoService;
use App\Services\Curso\RestaurarCursoService;
use App\Services\Examen\ListarEstudiantesCursoConEstadoService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class CursoController extends Controller
{
    /**
     * Lista de cursos del docente autenticado.
     *
     * @param  Request  $request  Request con el docente autenticado.
     * @param  ListarCursosDocenteService  $cursos  Servicio de cursos del docente.
     * @return View Vista pages.cursos.
     *
     * @author Valery D. Ortuno P <valerydariana98@gmail.com>
     *
     * @since  2026-10-24
     */
    public function index(Request $request, ListarCursosDocenteService $cursos): View
    {
        return view('pages.cursos', [
            'cursos' => $cursos->conMetricas((int) $request->user()->id_usuario),
        ]);
    }

    /**
     * "Crear curso": formulario de alta de un curso.
     *
     * @param  ListarGestionesService  $gestiones  Catálogo del selector "Gestion".
     * @return View Vista pages.curso-crear.
     *
     * @author Valery D. Ortuno P <valerydariana98@gmail.com>
     *
     * @since  2026-10-24
     */
    public function crear(ListarGestionesService $gestiones, ListarMateriasSelectorService $materias, Request $request): View
    {
        // Sin backRoute: "Crear curso" es una subopción del sidebar, no una
        // vista de detalle, así que x-ui.page-header no muestra flecha de volver.
        return view('pages.curso-crear', [
            'gestiones' => $gestiones->ejecutar(),
            'materias' => $materias->ejecutar((int) $request->user()->id_usuario),
        ]);
    }

    /**
     * Página "Eliminar curso": lista simple de todos los cursos del docente,
     * cada uno con su botón "Eliminar curso". Los cursos con ingresos o
     * incidencias van en $conHistorial: al pulsar "Eliminar" muestran el aviso
     * de bloqueo en vez del modal.
     *
     * @param  Request  $request  Request con el docente autenticado.
     * @param  ListarCursosDocenteService  $cursos  Cursos activos del docente.
     * @param  EliminarCursoService  $eliminar  Marca los cursos con historial.
     * @return View Vista pages.curso-eliminar.
     *
     * @author Alex Candia
     *
     * @since  2026-11-16
     */
    public function eliminar(Request $request, ListarCursosDocenteService $cursos, EliminarCursoService $eliminar): View
    {
        $activos = $cursos->activos((int) $request->user()->id_usuario);

        return view('pages.curso-eliminar', [
            'cursos' => $activos,
            'conHistorial' => $eliminar->conHistorial($activos->pluck('id_curso')->map(fn ($id): int => (int) $id)->all()),
        ]);
    }

    /**
     * Guarda el curso creado desde el formulario y vuelve a la lista de
     * cursos, donde se muestra el aviso de éxito.
     *
     * @param  StoreCursoRequest  $request  Datos validados (materia, grupo y gestión).
     * @param  RegistrarCursoService  $servicio  Servicio de alta.
     * @return RedirectResponse Redirige al listado de cursos con mensaje de éxito.
     *
     * @author Valery D. Ortuno P <valerydariana98@gmail.com>
     *
     * @since  2026-10-24
     */
    public function store(StoreCursoRequest $request, RegistrarCursoService $servicio): RedirectResponse
    {
        try {
            $servicio->ejecutar(
                $request->idMateria(),
                $request->numeroGrupo(),
                (int) $request->user()->id_usuario,
                $request->gestion(),
            );
        } catch (InvalidArgumentException $error) {
            // Curso repetido: el aviso va arriba del formulario y se conserva
            // lo escrito, como con cualquier error de validación.
            return back()->withErrors(['curso' => $error->getMessage()])->withInput();
        }

        return redirect()
            ->route('cursos')
            ->with('mensaje', 'Curso creado con exito');
    }

    /**
     * Devuelve cuántos auxiliares y estudiantes quedarían desvinculados si se
     * elimina el curso. Alimenta la advertencia del modal "Eliminar curso".
     *
     * @param  Curso  $curso  Curso de la URL.
     * @param  ContarAfectadosCursoService  $afectados  Servicio de conteos.
     * @return JsonResponse Conteos de auxiliares y estudiantes.
     *
     * @throws AuthorizationException Si el curso no es del docente (403).
     *
     * @author Alex Candia
     *
     * @since  2026-11-16
     */
    public function afectados(Curso $curso, ContarAfectadosCursoService $afectados): JsonResponse
    {
        Gate::authorize('eliminar', $curso);

        return response()->json($afectados->ejecutar($curso));
    }

    /**
     * Elimina el curso propio y vuelve a la lista con el aviso de éxito. Si la
     * petición espera JSON (el modal de la página "Eliminar curso"), devuelve
     * el mensaje para que la lista se actualice sin recargar. El servicio de
     * curso se encarga de eliminar también los exámenes del curso.
     *
     * @param  Request  $request  Request de la eliminación.
     * @param  Curso  $curso  Curso de la URL.
     * @param  EliminarCursoService  $servicio  Servicio de borrado.
     * @return RedirectResponse|JsonResponse Redirección al listado o mensaje JSON.
     *
     * @throws AuthorizationException Si el curso no es del docente (403).
     *
     * @author Alex Candia
     *
     * @since  2026-11-16
     */
    public function destroy(
        Request $request,
        Curso $curso,
        EliminarCursoService $servicio,
    ): RedirectResponse|JsonResponse {
        Gate::authorize('eliminar', $curso);

        $usuario = $request->user();
        abort_unless($usuario instanceof Usuario, 401);

        $servicio->ejecutar($usuario, $curso);

        if ($request->expectsJson()) {
            return response()->json(['mensaje' => 'Curso eliminado con exito']);
        }

        return redirect()
            ->route('cursos')
            ->with('mensaje', 'Curso eliminado con exito');
    }

    public function archivar(Request $request, Curso $curso, ArchivarCursoService $servicio): RedirectResponse|JsonResponse
    {
        $usuario = $request->user();
        abort_unless($usuario instanceof Usuario, 401);

        try {
            $servicio->ejecutar($usuario, $curso);
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                return response()->json(['errors' => $e->errors()], 422);
            }

            throw $e;
        }

        if ($request->expectsJson()) {
            return response()->json(['mensaje' => ArchivarCursoService::MENSAJE_EXITO]);
        }

        return redirect()->route('cursos.archivar-restaurar')->with('mensaje', ArchivarCursoService::MENSAJE_EXITO);
    }

    public function restaurar(Request $request, Curso $curso, RestaurarCursoService $servicio): RedirectResponse|JsonResponse
    {
        $usuario = $request->user();
        abort_unless($usuario instanceof Usuario, 401);

        try {
            $servicio->ejecutar($usuario, $curso);
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                return response()->json(['errors' => $e->errors()], 422);
            }

            throw $e;
        }

        if ($request->expectsJson()) {
            return response()->json(['mensaje' => RestaurarCursoService::MENSAJE_EXITO]);
        }

        return redirect()->route('cursos.archivar-restaurar')->with('mensaje', RestaurarCursoService::MENSAJE_EXITO);
    }

    /**
     * Vista de un curso: tarjetas de conteo y las secciones Estudiantes,
     * Habilitaciones y Auxiliares.
     *
     * @param  Curso  $curso  Curso de la URL.
     * @param  ListarEstudiantesCursoConEstadoService  $estudiantes  Servicio de conteos del curso.
     * @return View Vista pages.curso-detalle.
     *
     * @throws AuthorizationException Si el curso no es del docente (403).
     *
     * @author Valery D. Ortuno P <valerydariana98@gmail.com>
     *
     * @since  2026-10-24
     */
    public function detalle(Curso $curso, ListarEstudiantesCursoConEstadoService $estudiantes): View
    {
        Gate::authorize('gestionar', $curso);

        return view('pages.curso-detalle', [
            'curso' => $curso,
            'conteos' => $estudiantes->conteosPorEstado($curso->id_curso),
            // x-ui.page-header muestra la flecha "Volver" en vez del
            // hamburguesa cuando recibe $backRoute.
            'backRoute' => route('cursos'),
        ]);
    }

    /**
     * Página "Ver estudiantes": un selector con los cursos del docente y,
     * debajo, la sección Estudiantes del curso elegido.
     *
     * @param  Request  $request  Request con el docente autenticado.
     * @param  ListarCursosDocenteService  $cursos  Servicio de cursos activos.
     * @return View Vista pages.curso-ver.
     *
     * @throws AuthorizationException Si el curso no es del docente (403).
     *
     * @author Diego Tejerina <josediegotejerinamolina@gmail.com>
     *
     * @since  2026-11-15
     */
    public function verEstudiantes(Request $request, ListarCursosDocenteService $cursos): View
    {
        return $this->vistaSeccionCurso($request, $cursos, 'estudiantes');
    }

    /**
     * Página "Habilitar estudiantes": mismo selector de curso y la sección
     * Habilitaciones del elegido, con sus modales de cambio de estado.
     *
     * @param  Request  $request  Request con el docente autenticado.
     * @param  ListarCursosDocenteService  $cursos  Servicio de cursos activos.
     * @return View Vista pages.curso-ver.
     *
     * @throws AuthorizationException Si el curso no es del docente (403).
     *
     * @author Diego Tejerina <josediegotejerinamolina@gmail.com>
     *
     * @since  2026-11-15
     */
    public function habilitarEstudiantes(Request $request, ListarCursosDocenteService $cursos): View
    {
        return $this->vistaSeccionCurso($request, $cursos, 'habilitacion');
    }

    /**
     * Arma la página de una sola sección del curso: select de cursos del
     * docente y curso inicial desde ?curso=ID.
     *
     * @param  Request  $request  Request con el docente autenticado.
     * @param  ListarCursosDocenteService  $cursos  Servicio de cursos activos.
     * @param  string  $soloTab  Sección única a mostrar (estudiantes / habilitacion).
     * @return View Vista pages.curso-ver acotada a la sección.
     *
     * @throws AuthorizationException Si el curso no es del docente (403).
     */
    private function vistaSeccionCurso(Request $request, ListarCursosDocenteService $cursos, string $soloTab): View
    {
        $esEstudiantes = $soloTab === 'estudiantes';
        $idDocente = (int) $request->user()->id_usuario;
        // Ver y Habilitar estudiantes solo ofrecen cursos activos con estudiantes.
        $cursos = $cursos->conEstudiantes($idDocente);

        $cursoId = $request->integer('curso');
        $cursoSeleccionado = $cursoId > 0 ? $cursos->firstWhere('id_curso', $cursoId) : null;

        if ($cursoSeleccionado !== null) {
            // Red de seguridad: el select solo ofrece cursos propios, pero el id
            // llega por el query y se autoriza igual que el detalle.
            Gate::authorize('gestionar', $cursoSeleccionado);
        }

        return view('pages.curso-ver', [
            'cursos' => $cursos,
            'cursoSeleccionado' => $cursoSeleccionado,
            'soloTab' => $soloTab,
            'titulo' => $esEstudiantes ? 'Ver estudiantes' : 'Habilitar estudiantes',
            'mensajeSinCursos' => 'No tienes cursos activos con estudiantes.',
            'accionUrl' => $esEstudiantes
                ? route('cursos.ver-estudiantes')
                : route('cursos.habilitar-estudiantes'),
        ]);
    }
}

<?php

/**
 * @file    api.php
 *
 * @author  T1 - Tech One SRL
 *
 * @created 2026-09-24
 *
 * @updated 2026-10-09
 * @updated 2026-10-25
 * @updated 2026-11-05
 * @updated 2026-11-08
 * @updated 2026-11-16
 * @updated 2026-11-19
 * @updated 2026-11-24
 * @updated 2026-11-28
 *
 * @description Rutas JSON del backend.
 *
 * @changelog
 * - 2026-10-09  [Diego Tejerina]  feat: agregar listado de exámenes por curso (#138).
 * - 2026-10-09  [Diego Tejerina]  feat: confirmar y rechazar incidencias (#142).
 * - 2026-10-09  [Alisson D. Alvarado]  feat: detalle de incidencia de la central
 *   de riesgos, con error controlado 404 si no existe.
 * - 2026-10-25  [Alisson D. Alvarado]  feat: rutas para previsualizar y confirmar división de examen por ambientes.
 * - 2026-11-05  [Alex Candia]  feat: detalle de examen para precargar la pestaña Editar Examen.
 * - 2026-11-07  [Diego Tejerina]  feat: PUT de guardado del examen editado (#261).
 * - 2026-11-08  [OchoaCesar]  feat: GET de auxiliares del docente autenticado.
 * - 2026-11-08  [Alisson D. Alvarado]  feat: ruta para sugerir nombres de usuario.
 * - 2026-11-16  [OchoaCesar]  feat: DELETE de examen por curso (desvinculación
 *   lógica con guardas de inicio y de ingresos/incidencias).
 * - 2026-11-19  [Valery D. Ortuno P]  feat: detalle de solo lectura de un
 *   examen para Ver examenes (GET /examenes/{examen}/detalle).
 * - 2026-11-19  [Valery D. Ortuno P]  feat: agregar y eliminar ambientes desde
 *   el selector de Crear / Editar examen (POST y DELETE /ambientes).
 * - 2026-11-19  [Valery D. Ortuno P]  refactor: se quita DELETE /ambientes;
 *   los ambientes solo se agregan.
 * - 2026-11-24  [Equipo T1]  fix: conteo y marcado de leídas de notificaciones.
 * - 2026-11-27  [Alisson D. Alvarado <alvaradoalissondalet@gmail.com>]  refactor: retirar la actualización de cursos.
 * - 2026-11-28  [Valery D. Ortuno P]  refactor: se quita POST
 *   /invitaciones/{invitacion}/cancelar: una invitación enviada ya no se
 *   cancela, la responde el invitado (HU 131).
 * - 2026-11-28  [Valery D. Ortuno P]  feat: GET /mis-examenes y
 *   /mis-examenes/{examen}/detalle, el listado y el detalle de Ver examenes
 *   del auxiliar (mismo formato que los del docente).
 */

use App\Http\Controllers\Api\AmbienteController;
use App\Http\Controllers\Api\AuxiliaresDocenteController;
use App\Http\Controllers\Api\CambiarContrasenaController;
use App\Http\Controllers\Api\CentralRiesgoController;
use App\Http\Controllers\Api\ConfiguracionExamenDocenteController;
use App\Http\Controllers\Api\CursoDetalleController;
use App\Http\Controllers\Api\CursoEstudianteController;
use App\Http\Controllers\Api\CursoExamenController;
use App\Http\Controllers\Api\DetalleIncidenciaController;
use App\Http\Controllers\Api\DividirExamenController;
use App\Http\Controllers\Api\EstudianteExamenController;
use App\Http\Controllers\Api\ExamenDetalleController;
use App\Http\Controllers\Api\ExamenDocenteController;
use App\Http\Controllers\Api\ExamenEdicionController;
use App\Http\Controllers\Api\ExamenMonitoreoController;
use App\Http\Controllers\Api\ExamenValidacionController;
use App\Http\Controllers\Api\InvitacionExamenController;
use App\Http\Controllers\Api\LoginController;
use App\Http\Controllers\Api\MateriaController;
use App\Http\Controllers\Api\NotificacionController;
use App\Http\Controllers\Api\RecuperarContrasenaController;
use App\Http\Controllers\Api\RegistroController;
use App\Http\Controllers\Api\ReporteHorarioIngresoController;
use App\Http\Controllers\Api\ResolverIncidenciaController;
use App\Http\Controllers\ExamenesAuxiliarController;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->group(function (): void {
    Route::post('/auth/registro', [RegistroController::class, 'store'])
        ->name('api.auth.registro');

    Route::post('/auth/registro/sugerir-usuario', [RegistroController::class, 'sugerirUsuario'])
        ->middleware('throttle:60,1')
        ->name('api.auth.sugerir-usuario');

    Route::post('/auth/login', [LoginController::class, 'login'])
        ->name('api.auth.login');

    Route::post('/auth/recuperar-codigo', [RecuperarContrasenaController::class, 'solicitar'])
        ->middleware('throttle:10,1')
        ->name('api.auth.recuperar-codigo');

    Route::post('/auth/restablecer-contrasena', [RecuperarContrasenaController::class, 'restablecer'])
        ->middleware('throttle:10,1')
        ->name('api.auth.restablecer-contrasena');
});

// El proyecto autentica con sesiones Laravel: web aporta sesión y protección CSRF.
Route::middleware(['web', 'auth:web'])->group(function (): void {
    Route::post('/auth/cambiar-contrasena', [CambiarContrasenaController::class, 'cambiar'])
        ->name('api.auth.cambiar-contrasena');

    Route::post('/incidencias/{idIncidencia}/confirmar', [ResolverIncidenciaController::class, 'confirmar'])
        ->whereNumber('idIncidencia')
        ->name('api.incidencias.confirmar');

    Route::post('/incidencias/{idIncidencia}/rechazar', [ResolverIncidenciaController::class, 'rechazar'])
        ->whereNumber('idIncidencia')
        ->name('api.incidencias.rechazar');

    // Detalle de una incidencia: lo consume la futura vista "ver detalle"
    // de la central de riesgos. Requiere sesión porque expone datos del estudiante.
    Route::get('/incidencias/{idIncidencia}', [DetalleIncidenciaController::class, 'index'])
        ->whereNumber('idIncidencia')
        ->name('api.incidencias.detalle');

    // Notificaciones del usuario autenticado: historial, badge de nuevas y
    // marcado de leídas. Docentes y auxiliares ven solo lo que se les dirige.
    Route::get('/notificaciones', [NotificacionController::class, 'index'])
        ->name('api.notificaciones.index');

    Route::get('/notificaciones/conteo', [NotificacionController::class, 'conteo'])
        ->name('api.notificaciones.conteo');

    Route::patch('/notificaciones/leidas', [NotificacionController::class, 'marcarLeidas'])
        ->name('api.notificaciones.leidas');

    Route::patch('/notificaciones/{idNotificacion}/ocultar', [NotificacionController::class, 'ocultar'])
        ->whereNumber('idNotificacion')
        ->name('api.notificaciones.ocultar');

    // Ver examenes del auxiliar: solo sus examenes asignados (el controlador
    // exige el rol auxiliar).
    Route::get('/mis-examenes', [ExamenesAuxiliarController::class, 'listar'])
        ->name('api.auxiliar.examenes');
    Route::get('/mis-examenes/{examen}/detalle', [ExamenesAuxiliarController::class, 'detalle'])
        ->whereNumber('examen')
        ->name('api.auxiliar.examenes.detalle');

    Route::get('/examenes', [ExamenDocenteController::class, 'index'])
        ->middleware('docente')
        ->name('api.examenes.listar');

    Route::post('/cursos/{curso}/examenes/validar', [ExamenValidacionController::class, 'validar'])
        ->whereNumber('curso')
        ->middleware('docente')
        ->name('api.examenes.validar');

    Route::get('/examenes/{examen}/invitaciones', [InvitacionExamenController::class, 'index'])
        ->whereNumber('examen')
        ->middleware('docente')
        ->name('api.examenes.invitaciones.index');

    Route::get('/examenes/{examen}/docentes-invitables', [InvitacionExamenController::class, 'docentesInvitables'])
        ->whereNumber('examen')
        ->middleware('docente')
        ->name('api.examenes.docentes-invitables');

    Route::post('/examenes/{examen}/invitaciones', [InvitacionExamenController::class, 'enviar'])
        ->whereNumber('examen')
        ->middleware('docente')
        ->name('api.examenes.invitaciones.enviar');

    Route::post('/invitaciones/{invitacion}/aceptar', [InvitacionExamenController::class, 'aceptar'])
        ->whereNumber('invitacion')
        ->middleware('docente')
        ->name('api.invitaciones.aceptar');

    Route::post('/invitaciones/{invitacion}/rechazar', [InvitacionExamenController::class, 'rechazar'])
        ->whereNumber('invitacion')
        ->middleware('docente')
        ->name('api.invitaciones.rechazar');

    Route::get('/reportes/horarios-ingreso', [ReporteHorarioIngresoController::class, 'index'])
        ->name('api.reportes.horarios-ingreso');

    Route::get('/reportes/horarios-ingreso/exportar', [ReporteHorarioIngresoController::class, 'exportar'])
        ->name('api.reportes.horarios-ingreso.exportar');

    // Selector de ambientes de Crear / Editar examen: agregar uno que no esta
    // en la lista.
    Route::post('/ambientes', [AmbienteController::class, 'store'])
        ->middleware('docente')
        ->name('api.ambientes.crear');

    // Buscador de materias de Crear curso: agregar una materia que no esta en
    // el catalogo.
    Route::post('/materias', [MateriaController::class, 'store'])
        ->middleware('docente')
        ->name('api.materias.crear');

    // Detalle de solo lectura de un examen (Ver examenes): datos, reglas y
    // materiales permitidos con la configuracion del docente que lo consulta.
    Route::get('/examenes/{examen}/detalle', [ExamenDetalleController::class, 'mostrar'])
        ->whereNumber('examen')
        ->middleware('docente')
        ->name('api.examenes.detalle');

    Route::get('/examenes/{examen}/edicion', [ExamenEdicionController::class, 'mostrar'])
        ->whereNumber('examen')
        ->middleware('docente')
        ->name('api.examenes.edicion.mostrar');

    // Guardado de un examen editado (Task #261). La autorizacion (solo el
    // creador) y la validacion viven en UpdateExamenRequest.
    Route::put('/examenes/{examen}/edicion', [ExamenEdicionController::class, 'actualizar'])
        ->whereNumber('examen')
        ->middleware('docente')
        ->name('api.examenes.edicion.actualizar');

    Route::get('/examenes/{examen}/configuracion', [ConfiguracionExamenDocenteController::class, 'mostrar'])
        ->whereNumber('examen')
        ->middleware('docente')
        ->name('api.examenes.configuracion.mostrar');

    Route::put('/examenes/{examen}/configuracion', [ConfiguracionExamenDocenteController::class, 'actualizar'])
        ->whereNumber('examen')
        ->middleware('docente')
        ->name('api.examenes.configuracion.actualizar');

    Route::post('/examenes/{examen}/cursos/{curso}', [ConfiguracionExamenDocenteController::class, 'vincularCurso'])
        ->whereNumber('examen')
        ->whereNumber('curso')
        ->middleware('docente')
        ->name('api.examenes.cursos.vincular');

    // Eliminacion logica del examen en todos los cursos del docente: desvincula
    // examen_curso sin tocar los cursos ni los datos de otros docentes.
    Route::delete('/examenes/{examen}', [ConfiguracionExamenDocenteController::class, 'desvincularCursosPropios'])
        ->whereNumber('examen')
        ->middleware('docente')
        ->name('api.examenes.eliminar');

    // Eliminacion logica del examen en un curso puntual.
    Route::delete('/examenes/{examen}/cursos/{curso}', [ConfiguracionExamenDocenteController::class, 'desvincularCurso'])
        ->whereNumber('examen')
        ->whereNumber('curso')
        ->middleware('docente')
        ->name('api.examenes.cursos.desvincular');

    Route::get('/cursos/{curso}', [CursoDetalleController::class, 'mostrar'])
        ->whereNumber('curso')
        ->middleware('docente')
        ->name('api.cursos.detalle');

    Route::get('/cursos/{idCurso}/estudiantes', [CursoEstudianteController::class, 'index'])
        ->whereNumber('idCurso')
        ->middleware('docente')
        ->name('api.cursos.estudiantes.listar');

    Route::get('/cursos/{idCurso}/estudiantes/estado', [EstudianteExamenController::class, 'index'])
        ->whereNumber('idCurso')
        ->middleware('docente')
        ->name('api.cursos.estudiantes.estado.listar');

    Route::get('/examenes/{idExamen}/monitoreo', [ExamenMonitoreoController::class, 'asistencia'])
        ->whereNumber('idExamen')
        ->name('api.examenes.monitoreo.asistencia');

    Route::post('/examenes/{examen}/dividir/preview', [DividirExamenController::class, 'preview'])
        ->whereNumber('examen')
        ->middleware('docente')
        ->name('api.examenes.dividir.preview');

    Route::post('/examenes/{examen}/dividir/confirmar', [DividirExamenController::class, 'confirmar'])
        ->whereNumber('examen')
        ->middleware('docente')
        ->name('api.examenes.dividir.confirmar');

    Route::get('/cursos/{idCurso}/examenes', [CursoExamenController::class, 'index'])
        ->whereNumber('idCurso')
        ->name('api.cursos.examenes.listar');

    Route::get('/central-riesgo', [CentralRiesgoController::class, 'index'])
        ->name('api.central-riesgo.listar');

    // Auxiliares del docente autenticado (lista de la pantalla "Auxiliares"):
    // el docente sale de la sesión, nunca de un parámetro, para que nadie
    // vea auxiliares de otro docente. Solo lectura: no hay rutas de escritura.
    Route::get('/docentes/me/auxiliares', [AuxiliaresDocenteController::class, 'index'])
        ->middleware('docente')
        ->name('api.docentes.me.auxiliares');
});

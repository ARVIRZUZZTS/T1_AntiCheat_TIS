<?php

/**
 * @file    web.php
 *
 * @author  David E. Chavez T. <virzuzz12345@gmail.com>
 *
 * @updated 2026-11-28
 *
 * Rutas web del panel para vistas, controladores y componentes Livewire.
 *
 * @changelog
 * - [David E. Chavez T.] Rutas iniciales y monitor en vivo.
 * - [Alex Candia] Rutas de exámenes, cursos y reportes.
 * - [Alisson D. Alvarado] Central de riesgos, notificaciones y auxiliares.
 * - [OchoaCesar] Exámenes, auxiliares y archivo de cursos.
 * - [Valery D. Ortuno P] Cursos, permisos y asignación de auxiliares.
 * - [T1] Integración del registro de incidencias con el monitor.
 */

use App\Enums\CursoEstado;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ConfirmarRegistroController;
use App\Http\Controllers\CursoController;
use App\Http\Controllers\CursosAuxiliarController;
use App\Http\Controllers\ExamenController;
use App\Http\Controllers\ExamenesAuxiliarController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\Reporte\ExportarReporteAsistenciaController;
use App\Http\Controllers\Reporte\ExportarReporteIngresosIlegalesController;
use App\Http\Controllers\Reporte\ListarReporteIngresosIlegalesController;
use App\Http\Controllers\Reporte\ReporteController;
use App\Livewire\Admin\Backups as AdminBackups;
use App\Livewire\Admin\Bitacora as AdminBitacora;
use App\Livewire\Admin\CrearUsuario as AdminCrearUsuario;
use App\Livewire\Admin\GestionUsuarios as AdminGestionUsuarios;
use App\Livewire\Admin\Reportes\Cursos as AdminReportesCursos;
use App\Livewire\Admin\Reportes\Docentes as AdminReportesDocentes;
use App\Livewire\Admin\Reportes\Sistema as AdminReportesSistema;
use App\Livewire\Auxiliares\AsignarAuxiliar;
use App\Livewire\Auxiliares\CrearAuxiliar;
use App\Livewire\Auxiliares\DesvincularAuxiliar;
use App\Livewire\Auxiliares\EliminarAuxiliar;
use App\Livewire\Auxiliares\GestionAuxiliares;
use App\Livewire\Cursos\ArchivarRestaurarCurso;
use App\Livewire\Cursos\EliminarEstudiantes;
use App\Livewire\Examenes\EstudiantesCurso;
use App\Livewire\Invitaciones\Index as InvitacionesIndex;
use App\Livewire\Monitoreo\AccesoMonitor;
use App\Livewire\Monitoreo\MonitorEnVivo;
use App\Livewire\Perfil\CambiarContrasena;
use App\Models\Curso;
use App\Models\Usuario;
use App\Services\Curso\AsegurarCursoEditableService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

Route::middleware('auth')->group(function (): void {
    Route::get('/', InicioController::class)->name('inicio');
    Route::redirect('/inicio', '/');
    Route::get('/perfil/cambiar-contrasena', CambiarContrasena::class)->name('perfil.cambiar-contrasena');
    // El auxiliar solo consulta los cursos con asignacion activa.
    Route::get('/mis-cursos', CursosAuxiliarController::class)->name('auxiliar.cursos');
    // Examenes > Ver examenes del auxiliar (HU 24): la misma vista que el
    // docente, solo con los examenes a los que esta asignado (los de sus
    // cursos y los sueltos). Solo auxiliares.
    Route::get('/mis-examenes', [ExamenesAuxiliarController::class, 'index'])->name('auxiliar.examenes');
    Route::get('/monitoreo/proximos', AccesoMonitor::class)->name('monitoreo.proximos');
    Route::get('/monitoreo/ingreso', MonitorEnVivo::class)->defaults('modo', 'ingreso')->name('monitoreo.ingreso');
    Route::get('/monitoreo', MonitorEnVivo::class)->defaults('modo', 'monitor')->name('monitoreo');
    Route::get('/monitoreo/reportes/asistencia', MonitorEnVivo::class)
        ->defaults('modo', 'reportes')->defaults('tabReporte', 'asistencia')
        ->name('monitoreo.reportes.asistencia');
    Route::get('/monitoreo/reportes/horario-ingreso', MonitorEnVivo::class)
        ->defaults('modo', 'reportes')->defaults('tabReporte', 'horarios')
        ->name('monitoreo.reportes.horario-ingreso');
    Route::get('/monitoreo/reportes/ingresos-no-autorizados', MonitorEnVivo::class)
        ->defaults('modo', 'reportes')->defaults('tabReporte', 'ingresos')
        ->name('monitoreo.reportes.ingresos-no-autorizados');
    // Ruta vieja: redirige a la nueva pantalla de proximos examenes.
    Route::redirect('/monitoreo/acceso', '/monitoreo/proximos');

    Route::get('/auxiliares', GestionAuxiliares::class)->name('auxiliares');
    // Auxiliares · Asignar (HU 24): asignar un auxiliar ya creado a un curso o
    // a un examen futuro del docente, eligiendo si ve Ingreso, Monitor o las
    // dos. Docentes y auxiliares con permiso de coordinador.
    Route::get('/auxiliares/asignar', AsignarAuxiliar::class)
        ->middleware('puede-gestionar-auxiliares:asignar')
        ->name('auxiliares.asignar');
    // Solo el docente propietario puede desvincular auxiliares de sus cursos.
    Route::get('/auxiliares/desvincular', DesvincularAuxiliar::class)
        ->middleware('docente')
        ->name('auxiliares.desvincular');
    // Auxiliares · Crear: el alta de auxiliar como pagina propia (antes era un
    // modal dentro de GestionAuxiliares). Al guardar vuelve a la lista.
    // Docentes y auxiliares con permiso de coordinador.
    Route::get('/auxiliares/crear', CrearAuxiliar::class)
        ->middleware('puede-gestionar-auxiliares:crear')
        ->name('auxiliares.crear');
    // Auxiliares · Editar: marcador hasta que se implemente.
    Route::view('/auxiliares/editar', 'pages.en-desarrollo', [
        'titulo' => 'Editar auxiliar',
        'descripcion' => 'La edicion de auxiliares esta en desarrollo.',
    ])->name('auxiliares.editar');
    // Auxiliares · Eliminar: eliminación lógica de un auxiliar. Solo el
    // docente responsable; el auxiliar coordinador no elimina.
    Route::get('/auxiliares/eliminar', EliminarAuxiliar::class)
        ->middleware('docente')
        ->name('auxiliares.eliminar');

    // Invitaciones: hoy un solo componente con pestanhas Enviar/Recibir. Se
    // separa en dos subopciones; ambas sirven el mismo componente de momento y
    // el Bloque 2 las divide en dos paginas. La ruta vieja /invitaciones redirige.
    Route::redirect('/invitaciones', '/invitaciones/enviar');
    // Mismo componente, dos paginas: el `tab` llega como default de ruta y fija la
    // vista (Enviar o Aceptar invitacion), sin conmutador interno.
    Route::get('/invitaciones/enviar', InvitacionesIndex::class)->defaults('tab', 'enviar')->name('invitaciones.enviar');
    Route::get('/invitaciones/aceptar', InvitacionesIndex::class)->defaults('tab', 'recibir')->name('invitaciones.aceptar');

    Route::view('/monitoreo/mock', 'livewire.monitoreo.mock')->name('monitoreo.mock');

    // Reportes: cada tipo es una subopcion del sidebar y muestra solo su
    // seccion, reutilizando la vista con los selectores compartidos.
    Route::redirect('/reportes', '/reportes/asistencia')->name('reportes');
    Route::get('/reportes/asistencia', [ReporteController::class, 'asistencia'])
        ->name('reportes.asistencia');
    Route::get('/reportes/horario-ingreso', [ReporteController::class, 'horarioIngreso'])
        ->name('reportes.horario-ingreso');
    Route::get('/reportes/intentos-no-autorizados', [ReporteController::class, 'intentosNoAutorizados'])
        ->name('reportes.intentos-no-autorizados');

    Route::get('/reportes/ingresos-ilegales/exportar/{examen}', ExportarReporteIngresosIlegalesController::class)
        ->name('reportes.ingresos-ilegales.exportar');

    Route::get('/reportes/asistencia/exportar/{examen}', [ExportarReporteAsistenciaController::class, 'exportar'])
        ->name('reportes.asistencia.exportar');

    Route::get('/reportes/ingresos-ilegales', ListarReporteIngresosIlegalesController::class)
        ->name('reportes.ingresos-ilegales');
    Route::view('/notificaciones', 'pages.notificaciones')->name('notificaciones');

    // Destino de "Ver detalle" de las notificaciones (HU 12 · T4). La pantalla de
    // detalle aún no existe: se deja la ruta lista con un placeholder navegable.
    Route::get('/incidencias/{id}', fn (int $id) => view('pages.incidencia-detalle', ['id' => $id]))
        ->whereNumber('id')
        ->name('incidencias.detalle');
});

// Autenticación real (reemplaza a /dev/login).
Route::middleware('guest')->group(function (): void {
    Route::view('/login', 'pages.login')->name('login');
    Route::view('/registro', 'pages.registro-docente')->name('registro');
    Route::view('/solicitud-revision', 'pages.solicitud-revision')->name('solicitud-revision');
    Route::view('/recuperar-contrasena', 'pages.recuperar-contrasena')->name('password.recuperar');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Confirmación del correo de un docente institucional (HU 27). La firma se
// valida dentro del controlador, así un enlace vencido avisa en el login en
// lugar de devolver un 403.
Route::get('/registro/confirmar/{usuario}', ConfirmarRegistroController::class)
    ->whereNumber('usuario')
    ->name('registro.confirmar');

// Panel del administrador (rol administrador). Docentes y auxiliares reciben
// 403 a todo esto, también por URL (middleware `administrador`).
Route::middleware(['auth', 'administrador'])->prefix('admin')->name('admin.')->group(function (): void {
    // El administrador no tiene pantalla de inicio: entra directo a Bitacora.
    Route::redirect('/', '/admin/bitacora');
    Route::get('/usuarios', AdminGestionUsuarios::class)->name('usuarios');
    Route::get('/usuarios/crear', AdminCrearUsuario::class)->name('usuarios.crear');
    Route::view('/roles', 'pages.admin.roles')->name('roles');
    Route::get('/bitacora', AdminBitacora::class)->name('bitacora');
    // Reportes generales / del sistema (solo lectura), en subsecciones.
    Route::redirect('/reportes', '/admin/reportes/docentes');
    Route::get('/reportes/docentes', AdminReportesDocentes::class)->name('reportes.docentes');
    Route::get('/reportes/cursos', AdminReportesCursos::class)->name('reportes.cursos');
    Route::get('/reportes/sistema', AdminReportesSistema::class)->name('reportes.sistema');
    Route::get('/backups', AdminBackups::class)->name('backups');
    Route::get('/backups/descargar/{archivo}', [BackupController::class, 'descargar'])
        ->name('backups.descargar');
});

Route::middleware(['auth', 'docente'])->group(function (): void {
    Route::view('/docentes', 'pages.docentes')->name('docentes');

    // Central de riesgos (HU 10): solo para docentes. La vista aporta el
    // layout; los datos los resuelve el componente Livewire ListaEstudiantes.
    // Se separa en dos subopciones (Incidencias / Sospechosos); de momento
    // ambas sirven la misma vista y el Bloque 2 recorta las pestanhas de cada
    // una. La ruta vieja /central-riesgo redirige a Incidencias.
    Route::redirect('/central-riesgo', '/central-riesgo/incidencias');
    Route::view('/central-riesgo/incidencias', 'pages.central-riesgo')->name('central-riesgo.incidencias');
    Route::view('/central-riesgo/sospechosos', 'pages.central-riesgo-sospechosos')->name('central-riesgo.sospechosos');

    // Sección Cursos: la lista, el formulario "Crear curso" (y su envío) y la
    // vista de cada curso con estudiantes y habilitaciones. Que el curso sea
    // del docente lo decide CursoPolicy en el controlador.
    Route::get('/cursos', [CursoController::class, 'index'])->name('cursos');
    Route::get('/cursos/crear', [CursoController::class, 'crear'])->name('cursos.crear');
    // Cursos · Ver estudiantes / Habilitar estudiantes: selector de curso +
    // la seccion correspondiente (el detalle conserva las dos pestañas).
    Route::get('/cursos/ver', fn (Request $request) => redirect()->route(
        'cursos.ver-estudiantes',
        $request->only('curso'),
    ))->name('cursos.ver');
    Route::get('/cursos/ver-estudiantes', [CursoController::class, 'verEstudiantes'])
        ->name('cursos.ver-estudiantes');
    // Cursos · Eliminar estudiantes (HU 34): quita la lista de un curso activo
    // si todavia no tomo examenes ni tiene ingresos.
    Route::get('/cursos/eliminar-estudiantes', EliminarEstudiantes::class)
        ->name('cursos.eliminar-estudiantes');
    Route::get('/cursos/habilitar-estudiantes', [CursoController::class, 'habilitarEstudiantes'])
        ->name('cursos.habilitar-estudiantes');
    Route::get('/cursos/cargar-csv', function (Request $request) {
        $cursoId = $request->integer('curso');

        if ($cursoId <= 0) {
            return view('pages.cursos-cargar-csv', ['curso' => null]);
        }

        $curso = Curso::query()->findOrFail($cursoId);
        Gate::authorize('gestionar', $curso);
        if ($curso->estado !== CursoEstado::EnCurso->value) {
            throw ValidationException::withMessages([
                'curso' => 'Solo puedes cargar estudiantes en cursos activos.',
            ]);
        }
        app(AsegurarCursoEditableService::class)->asegurarCursoEditable($curso, 'curso');

        return view('pages.cursos-cargar-csv', ['curso' => $curso]);
    })->name('cursos.cargar-csv');
    Route::get('/cursos/eliminar', [CursoController::class, 'eliminar'])->name('cursos.eliminar');
    // Archivar / Restaurar: una sola lista de cursos, archivados al final. Los
    // POST son el endpoint canónico de cada acción (los confirma el componente).
    Route::get('/cursos/archivar-restaurar', ArchivarRestaurarCurso::class)->name('cursos.archivar-restaurar');
    Route::post('/cursos/{curso}/archivar', [CursoController::class, 'archivar'])
        ->whereNumber('curso')
        ->name('cursos.archivar.store');
    Route::post('/cursos/{curso}/restaurar', [CursoController::class, 'restaurar'])
        ->whereNumber('curso')
        ->name('cursos.restaurar.store');
    Route::post('/cursos', [CursoController::class, 'store'])->name('cursos.store');
    // Cursos · Eliminar curso: conteo previo para el modal y borrado definitivo.
    // Solo el docente dueño puede hacerlo (CursoPolicy::eliminar).
    Route::get('/cursos/{curso}/afectados', [CursoController::class, 'afectados'])
        ->whereNumber('curso')
        ->name('cursos.eliminar.afectados');
    Route::delete('/cursos/{curso}', [CursoController::class, 'destroy'])
        ->whereNumber('curso')
        ->name('cursos.destroy');
    Route::get('/cursos/{curso}', [CursoController::class, 'detalle'])
        ->whereNumber('curso')
        ->name('cursos.detalle');

    Route::get('/cursos/{curso}/estudiantes/estado', EstudiantesCurso::class)
        ->name('cursos.estudiantes.estado');
    // Sección Exámenes: una sola página con el listado global del docente y las
    // cuatro pestañas. Las rutas por curso se mantienen por compatibilidad.
    Route::get('/examenes', [ExamenController::class, 'index'])->name('examenes');
    Route::get('/examenes/curso/{curso}', [ExamenController::class, 'curso'])
        ->whereNumber('curso')
        ->name('examenes.curso');
    // Alta por curso (legado): se renombra a examenes.curso.crear para liberar
    // el nombre examenes.crear, que ahora usa la pagina nueva "Crear examen"
    // con selector de curso (Bloque 2). Se llega por URL directa.
    Route::get('/examenes/curso/{curso}/crear', [ExamenController::class, 'crear'])
        ->whereNumber('curso')
        ->name('examenes.curso.crear');

    // Examenes · Crear: selector de curso + el formulario de alta que ya
    // existe (reutiliza x-ui.form-crear-examen).
    Route::get('/examenes/crear', [ExamenController::class, 'crearFormulario'])->name('examenes.crear');
    // Examenes · Editar / Dividir: reutilizan el parcial de la seccion acotado
    // a su pestaña (selector de examen + formulario/edicion y division por API).
    Route::get('/examenes/editar', [ExamenController::class, 'editarVista'])->name('examenes.editar');
    Route::get('/examenes/dividir', [ExamenController::class, 'dividirVista'])->name('examenes.dividir');
    // Examenes · Eliminar: página propia con la lista de todos los exámenes
    // del docente y el botón de eliminación por curso (la eliminación deja de
    // vivir en los listados existentes).
    Route::get('/examenes/eliminar', [ExamenController::class, 'eliminarVista'])->name('examenes.eliminar');

    // Alta de examen desde su formulario. La validación vive en
    // StoreExamenRequest y el alta en RegistrarExamenService.
    Route::post('/cursos/{curso}/examenes', [ExamenController::class, 'store'])
        ->name('cursos.examenes.store');
});

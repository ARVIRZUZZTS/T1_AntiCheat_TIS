<?php

/**
 * @file    ListadoExamenesVistaTest.php
 *
 * @author  OchoaCesar <cesareduardonick@gmail.com>
 *
 * @created 2026-10-09
 *
 * @updated 2026-10-10
 * @updated 2026-10-24
 * @updated 2026-10-25
 * @updated 2026-11-04
 * @updated 2026-11-05
 * @updated 2026-11-14
 * @updated 2026-11-24
 * @updated 2026-11-27
 *
 * @description
 * Pruebas de la vista del listado de exámenes: verifican sobre la fuente de las
 * vistas y de las rutas que el parcial consulta con fetch el endpoint global
 * /api/examenes o el endpoint /api/cursos/{idCurso}/examenes, que la página
 * única de Exámenes lo incrusta, que la tarjeta sigue un diseño horizontal
 * (ícono, badge invertido, grid con labels en mayúsculas y valores mono, fecha
 * en dd/mm/yyyy) con los campos del criterio (tipo, estado, fecha, horario,
 * ambientes e ingresados), que las acciones viven en cuatro pestañas y que las
 * rutas no resuelven los exámenes server-side.
 *
 * Son aserciones de fuente, al estilo de BuscadorEstudiantesMateriaTest:
 * el comportamiento de la consulta en sí lo cubre ListarExamenesCursoTest y
 * ListarExamenesDocenteTest.
 *
 * @see  resources/views/partials/examenes-curso.blade.php
 * @see  resources/views/pages/examenes.blade.php
 * @see  resources/views/pages/examenes-curso.blade.php
 * @see  routes/web.php
 * @see  App\Http\Controllers\Api\CursoExamenController
 * @see  App\Http\Controllers\Api\ExamenDocenteController
 *
 * @changelog
 * - 2026-10-09  [OchoaCesar]  test: creación inicial.
 * - 2026-10-10  [OchoaCesar]  test: cubrir el diseño de las tarjetas (labels con
 *   dos puntos, badges invertidos, fechaDe, mono) y que sigue sin haber
 *   "Ver Detalles" ni inscritos en la vista.
 * - 2026-10-24  [Valery D. Ortuno P]  test: el parcial pasa a
 *   examenes-curso.blade.php y lo incrusta la página de exámenes del curso
 *   (ya no una pestaña x-if del detalle). El header ya no tiene "Crear
 *   examen" sino Invitar docente / Dividir examen, y los textos van sin
 *   acentos.
 * - 2026-10-25  [Alex Candia]  test: las acciones pasan a cuatro pestañas y la
 *   página pasa catálogos y permiso de alta al parcial.
 * - 2026-10-25  [Alex Candia]  test: la página única de Exámenes monta el
 *   parcial y el selector de materia oculta las pestañas sin selección.
 * - 2026-11-04  [Alex Candia]  test: los selectores de Invitar y Dividir solo
 *   listan exámenes con fecha y hora futuras, sin filtrar el listado completo.
 * - 2026-11-05  [Alex Candia]  test: Editar Examen solo ofrece exámenes propios,
 *   consulta su detalle y precarga el formulario sin enviar cambios.
 * - 2026-11-14  [Alex Candia]  test: la página única ya no tiene selector de
 *   materia, usa el endpoint global, muestra el curso en las etiquetas y el
 *   formulario de alta permite elegir el curso.
 * - 2026-11-23  [Valery D. Ortuno P]  test: la tarjeta de Ver examenes ya no
 *   muestra ingresos ni ambientes (estan en el detalle) y el numero del filtro
 *   lleva espacio.
 * - 2026-11-24  [Equipo T1]  test: toda etiqueta de examen lleva gestion, con
 *   mapa completo de cursos propios y texto de respaldo.
 * - 2026-11-24  [Equipo T1]  test: el alta toma los tipos de TipoExamen, que ya
 *   incluye primer/segundo parcial y otro con nombre libre.
 * - 2026-11-27  [Equipo T1]  test: alta y edicion consultan los examenes del
 *   docente y muestran el aviso cuando la fecha ya esta ocupada.
 */

namespace Tests\Feature\Examenes;

use App\Enums\TipoExamen;
use Tests\TestCase;

class ListadoExamenesVistaTest extends TestCase
{
    /**
     * Devuelve el fuente de una vista o archivo del proyecto.
     */
    private function fuente(string $ruta): string
    {
        $contenido = file_get_contents($ruta);

        $this->assertIsString($contenido);

        return $contenido;
    }

    private function fuenteParcial(): string
    {
        return $this->fuente(resource_path('views/partials/examenes-curso.blade.php'));
    }

    private function fuenteLista(): string
    {
        return $this->fuente(resource_path('views/partials/examenes-lista.blade.php'));
    }

    public function test_el_parcial_consulta_el_endpoint_de_examenes(): void
    {
        $parcial = $this->fuenteParcial();

        $this->assertStringContainsString('fetch(', $parcial);
        $this->assertStringContainsString('api.cursos.examenes.listar', $parcial);
    }

    public function test_el_parcial_renderiza_la_lista_con_alpine_y_no_con_blade(): void
    {
        $parcial = $this->fuenteParcial();

        $this->assertStringContainsString('<template x-for="examen in examenes" :key="examen.id">', $parcial);
        $this->assertStringContainsString('<template x-for="examen in examenesDisponibles"', $parcial);
        $this->assertStringNotContainsString('@forelse', $parcial);
        $this->assertStringNotContainsString('$examenes', $parcial);
    }

    public function test_el_parcial_muestra_los_campos_del_criterio(): void
    {
        $parcial = $this->fuenteParcial();

        // Estado debajo del tipo, con las dos etiquetas del contrato del endpoint.
        $this->assertStringContainsString("examen.estado === 'Programado'", $parcial);
        $this->assertStringContainsString("examen.estado === 'En curso'", $parcial);
        $this->assertStringContainsString("examen.estado === 'Finalizado'", $parcial);

        // Ítem: fecha, horario, ambientes e ingresados, con dos puntos.
        $this->assertStringContainsString('>Fecha:<', $parcial);
        $this->assertStringContainsString('>Horario:<', $parcial);
        $this->assertStringContainsString('>Ambientes:<', $parcial);
        $this->assertStringContainsString('>Ingresos:<', $parcial);
        $this->assertStringContainsString('examen.ingresados', $parcial);
        $this->assertStringContainsString('ambientesDe(examen)', $parcial);

        // Solo ingresados: sin el total de inscritos.
        $this->assertStringNotContainsString('examen.inscritos', $parcial);

        // Campos que el criterio pidió quitar.
        $this->assertStringNotContainsString('>Duración<', $parcial);
        $this->assertStringNotContainsString('>Inscritos<', $parcial);

        // La vista no indica cuántos exámenes se consultaron.
        $this->assertStringNotContainsString('x-text="examenes.length', $parcial);
    }

    public function test_las_tarjetas_tienen_el_diseno_horizontal(): void
    {
        $parcial = $this->fuenteParcial();

        // Las cuatro pestañas de gestión viven en la misma página.
        $this->assertStringContainsString('aria-label="Opciones de examenes"', $parcial);
        $this->assertStringNotContainsString('Ver examenes', $parcial);
        $this->assertStringContainsString('Ver Lista de Examenes', $parcial);
        $this->assertStringContainsString('Crear Examen', $parcial);
        $this->assertStringContainsString('Editar Examen', $parcial);
        $this->assertStringContainsString('Invitar Docente a Examen', $parcial);
        $this->assertStringContainsString('Dividir Examen', $parcial);

        // Tarjeta horizontal con ícono y badges invertidos respecto al diseño anterior.
        $this->assertStringContainsString('lg:w-72', $parcial);
        $this->assertStringContainsString('type="gray" class="mt-1" x-show="examen.estado === \'Programado\'"', $parcial);
        $this->assertStringContainsString('type="brand" class="mt-1 gap-1" x-show="examen.estado === \'Finalizado\'"', $parcial);

        // Grid de datos con valores mono y de ingresos en negrita.
        $this->assertStringContainsString('grid flex-1 grid-cols-2 gap-4 sm:grid-cols-4', $parcial);
        $this->assertStringContainsString('font-mono text-body', $parcial);
        $this->assertStringContainsString('font-bold text-heading', $parcial);
        $this->assertStringContainsString('fechaDe(examen)', $parcial);

        // Sin botón de acción: no existe la pantalla de detalle del examen.
        $this->assertStringNotContainsString('>Ver Detalles<', $parcial);
    }

    public function test_el_parcial_tiene_los_estados_de_carga_error_y_vacio(): void
    {
        $parcial = $this->fuenteParcial();

        $this->assertStringContainsString("estado === 'cargando'", $parcial);
        $this->assertStringContainsString("estado === 'error'", $parcial);
        $this->assertStringContainsString("estado === 'listo'", $parcial);
        $this->assertStringContainsString('Reintentar', $parcial);
        $this->assertStringContainsString('No hay examenes registrados.', $parcial);
    }

    public function test_los_selectores_solo_listan_examenes_con_fecha_y_hora_futuras(): void
    {
        $parcial = $this->fuenteParcial();

        $this->assertStringContainsString("ahora: @js(now()->format('Y-m-d H:i'))", $parcial);
        $this->assertStringContainsString('get examenesDisponibles()', $parcial);
        $this->assertStringContainsString("const inicio = examen.fecha + ' ' + (examen.hora_inicio || '00:00');", $parcial);
        $this->assertStringContainsString('return inicio > this.ahora;', $parcial);
        $this->assertStringContainsString('x-for="examen in examenesDisponibles"', $parcial);
        $this->assertStringContainsString('x-for="examen in examenesProgramados"', $parcial);
        $this->assertStringContainsString('No hay examenes programados para dividir.', $parcial);
        $this->assertStringContainsString('No hay examenes futuros para mostrar.', $parcial);
        $this->assertStringContainsString('<template x-for="examen in examenes" :key="examen.id">', $parcial);
        $this->assertStringContainsString("tab === 'editar'", $parcial);
        $this->assertStringContainsString('id="examen-editar"', $parcial);
        $this->assertStringContainsString('id="examen-dividir"', $parcial);

        $this->assertStringContainsString('gestionesPorCurso: @js($gestionesPorCurso->all())', $parcial);
        $this->assertStringContainsString('const gestiones = (examen.cursos || [])', $parcial);
        $this->assertStringContainsString("return gestiones || 'Gestion no registrada';", $parcial);
        $this->assertStringContainsString('this.fechaDe(examen), this.gestionDe(examen)', $parcial);
        $this->assertStringContainsString('class="mb-2.5 block text-sm font-medium text-heading"', $parcial);
        $this->assertStringContainsString('class="block w-full rounded-base border border-default-medium bg-neutral-secondary-medium px-3 py-2.5 text-sm text-heading shadow-xs focus:border-brand focus:ring-brand"', $parcial);
    }

    public function test_editar_carga_el_formulario_sin_enviar_cambios(): void
    {
        $parcial = $this->fuenteParcial();
        $formulario = $this->fuente(resource_path('views/components/ui/form-crear-examen.blade.php'));

        $this->assertStringContainsString('get examenesProgramados()', $parcial);
        $this->assertStringContainsString("examenesDisponibles.filter((examen) => examen.estado === 'Programado')", $parcial);
        $this->assertStringContainsString('get examenesEditables()', $parcial);
        $this->assertStringContainsString('examenesProgramados.filter((examen) => Boolean(examen.es_propio))', $parcial);
        $this->assertStringContainsString('api.examenes.edicion.mostrar', $parcial);
        $this->assertStringContainsString('modo="editar"', $parcial);
        $this->assertStringContainsString('x-for="examen in examenesEditables"', $parcial);

        $this->assertStringContainsString('x-on:editar-examen-datos.window="cargarEdicion($event.detail)"', $formulario);
        $this->assertStringContainsString('x-on:submit.prevent', $formulario);
        $this->assertStringContainsString("type=\"{{ \$esEdicion ? 'button' : 'submit' }}\"", $formulario);
        $this->assertStringContainsString('todosLosErrores().length > 0', $formulario);
        $this->assertStringContainsString("'Revisa los datos del examen'", $formulario);
        $this->assertStringNotContainsString('examenes.update', $parcial);
    }

    public function test_la_pagina_de_examenes_monta_el_parcial(): void
    {
        $pagina = $this->fuente(resource_path('views/pages/examenes.blade.php'));

        $this->assertStringContainsString("@include('partials.examenes-lista', [", $pagina);
        $this->assertStringContainsString("'cursos' => \$cursos", $pagina);
        $this->assertStringContainsString("'cursoInicial' => \$cursoInicial", $pagina);
        $this->assertStringNotContainsString('>Ver examenes<', $pagina);
        $this->assertStringNotContainsString('>Crear examen<', $pagina);
        $this->assertStringNotContainsString("'examenes' => \$examenes", $pagina);
    }

    public function test_el_parcial_ya_no_tiene_selector_de_materia(): void
    {
        $parcial = $this->fuenteParcial();

        $this->assertStringNotContainsString('label="Materia"', $parcial);
        $this->assertStringNotContainsString('x-model="cursoSeleccionado"', $parcial);
        $this->assertStringNotContainsString('x-show="hayCurso"', $parcial);
        $this->assertStringNotContainsString('Selecciona una materia', $parcial);
        $this->assertStringContainsString("route('api.examenes.listar')", $parcial);
    }

    public function test_la_pagina_unica_muestra_todos_los_examenes_del_docente(): void
    {
        $parcial = $this->fuenteParcial();
        $pagina = $this->fuente(resource_path('views/pages/examenes.blade.php'));

        $this->assertStringContainsString("route('api.cursos.examenes.listar', ['idCurso' => '__CURSO__'])", $parcial);
        $this->assertStringContainsString('$listadoGlobal = $curso === null;', $parcial);
        $this->assertStringNotContainsString("'puedeCrearExamen'", $pagina);
        $this->assertStringNotContainsString('@if ($cursos->isEmpty())', $pagina);
    }

    public function test_el_alta_permite_elegir_el_curso_en_la_pagina_unica(): void
    {
        $formulario = $this->fuente(resource_path('views/components/ui/form-crear-examen.blade.php'));

        $this->assertStringContainsString("'cursos' => [],", $formulario);
        $this->assertStringContainsString('$tieneSelectorCurso = ! $esEdicion && $opcionesCursos !== [];', $formulario);
        $this->assertStringContainsString('label="Curso"', $formulario);
        $this->assertStringContainsString('name="curso_id"', $formulario);
        $this->assertStringContainsString('@click="agregarCurso(curso.id)"', $formulario);
        $this->assertStringContainsString('this.nombreCurso = curso.nombre;', $formulario);
        $this->assertStringContainsString("old('curso_id', \$idCursoFijo)", $formulario);
        $this->assertStringContainsString(':cursos="$listadoGlobal ? $opcionesCursos : []"', $this->fuenteParcial());
    }

    public function test_el_formulario_toma_los_tipos_de_examen_del_enum(): void
    {
        $formulario = $this->fuente(resource_path('views/components/ui/form-crear-examen.blade.php'));

        $this->assertStringContainsString('use App\Enums\TipoExamen;', $formulario);
        $this->assertStringContainsString('$opciones = $tipos ?? TipoExamen::opciones();', $formulario);
        $this->assertStringNotContainsString("'examen parcial'", $formulario);
        $this->assertStringNotContainsString("'Examen parcial'", $formulario);
    }

    public function test_el_enum_ofrece_la_nueva_division_del_parcial(): void
    {
        $this->assertSame([
            'examen primer parcial' => 'Examen primer parcial',
            'examen segundo parcial' => 'Examen segundo parcial',
            'examen final' => 'Examen final',
            'segunda instancia' => 'Segunda instancia',
            'examen de mesa' => 'Examen de mesa',
            'otro' => 'Otro',
        ], TipoExamen::opciones());

        $this->assertSame('Examen de recuperación', TipoExamen::etiquetaDe('otro', '  Examen de recuperación  '));
        $this->assertSame('Otro', TipoExamen::etiquetaDe('otro'));
    }

    public function test_el_formulario_pide_nombre_libre_para_el_tipo_otro(): void
    {
        $formulario = $this->fuente(resource_path('views/components/ui/form-crear-examen.blade.php'));
        $peticion = $this->fuente(app_path('Http/Requests/StoreExamenRequest.php'));
        $registrar = $this->fuente(app_path('Services/Examen/RegistrarExamenService.php'));
        $actualizar = $this->fuente(app_path('Services/Examen/ActualizarExamenService.php'));

        $this->assertStringContainsString("nombreExamen: @js(old('nombre_examen', ''))", $formulario);
        $this->assertStringContainsString('get esOtro()', $formulario);
        $this->assertMatchesRegularExpression('/<div x-show="esOtro" x-cloak>\s*<x-ui\.input\s+label="Nombre del examen"/', $formulario);
        $this->assertStringContainsString('x-bind:required="esOtro"', $formulario);
        $this->assertStringContainsString('nombre_examen: this.nombreExamenEnviado,', $formulario);
        $this->assertStringContainsString("this.nombreExamen = datos.nombre_examen ?? '';", $formulario);
        $this->assertStringContainsString("'required_if:tipo_examen,'.TipoExamen::Otro->value", $peticion);
        $this->assertStringContainsString('$this->nombreExamen(', $registrar);
        $this->assertStringContainsString('$this->nombreExamen(', $actualizar);
    }

    public function test_el_formulario_avisa_si_el_docente_ya_tiene_examen_ese_dia(): void
    {
        $formulario = $this->fuente(resource_path('views/components/ui/form-crear-examen.blade.php'));

        $this->assertStringContainsString('urlListaExamenes: @js(route(\'api.examenes.listar\'))', $formulario);
        $this->assertStringContainsString('fechaOriginal: @js(old(\'fecha\', \'\'))', $formulario);
        $this->assertStringContainsString('async hayExamenEnFecha(fecha, idExcluido = null)', $formulario);
        $this->assertStringContainsString("String(examen.id ?? '') !== String(idExcluido ?? '')", $formulario);
        $this->assertStringContainsString('x-on:submit="confirmarCreacion($event)"', $formulario);
        $this->assertStringContainsString('async confirmarCreacion(evento)', $formulario);
        $this->assertStringContainsString('¿Esta seguro de crear otro examen para ese dia?', $formulario);
        $this->assertStringContainsString('this.fecha !== this.fechaOriginal', $formulario);
        $this->assertStringContainsString('this.fechaOriginal = this.fecha;', $formulario);
        $this->assertStringContainsString('async guardar()', $formulario);
        $this->assertStringContainsString('¿Esta seguro de guardar el examen en ese dia?', $formulario);
        $this->assertStringContainsString('confirmarEdicion()', $formulario);
        $this->assertStringContainsString('Ya tiene un examen programado para el', $formulario);
        $this->assertStringContainsString('Examen ya programado', $formulario);
        $this->assertStringContainsString("{{ \$esEdicion ? 'Guardar cambios' : 'Crear' }}", $formulario);
        $this->assertMatchesRegularExpression('/>\s*Cancelar\s*</', $formulario);
        $this->assertStringContainsString('enviarCreacion()', $formulario);
        $this->assertStringContainsString('HTMLFormElement.prototype.submit.call(formulario)', $formulario);
        $this->assertStringNotContainsString('requestSubmit', $formulario);
    }

    public function test_el_alta_valida_antes_de_mostrar_el_aviso_de_fecha_repetida(): void
    {
        $formulario = $this->fuente(resource_path('views/components/ui/form-crear-examen.blade.php'));
        $rutas = $this->fuente(base_path('routes/api.php'));

        $this->assertStringContainsString("urlValidarExamenBase: @js(route('api.examenes.validar'", $formulario);
        $this->assertStringContainsString('async validarCreacion(formulario)', $formulario);
        $this->assertStringContainsString("Route::post('/cursos/{curso}/examenes/validar'", $rutas);
        $this->assertStringContainsString("name('api.examenes.validar')", $rutas);

        $inicio = strpos($formulario, 'async confirmarCreacion(evento)');
        $fin = strpos($formulario, 'async validarCreacion(formulario)');

        $this->assertIsInt($inicio);
        $this->assertIsInt($fin);

        $bloque = substr($formulario, $inicio, $fin - $inicio);
        $validar = strpos($bloque, 'await this.validarCreacion(');
        $aviso = strpos($bloque, 'this.avisoMismoDia = true;');

        $this->assertIsInt($validar);
        $this->assertIsInt($aviso);
        $this->assertLessThan($aviso, $validar);
    }

    public function test_el_alta_no_muestra_el_error_generico_de_la_prevalidacion(): void
    {
        $formulario = $this->fuente(resource_path('views/components/ui/form-crear-examen.blade.php'));

        $this->assertStringContainsString('id="{{ $idPrefijo }}_nuevo_ambiente_tipo"', $formulario);
        $this->assertStringContainsString('id="{{ $idPrefijo }}_nuevo_ambiente_nombre"', $formulario);
        $this->assertStringNotContainsString(":id=\"idPrefijo + '_nuevo_ambiente_nombre'\"", $formulario);

        $this->assertStringContainsString('tieneSelectorCurso: @js($tieneSelectorCurso)', $formulario);
        $this->assertStringContainsString('cursoValido()', $formulario);
        $this->assertStringContainsString("this.errores = { cursos: 'Seleccione al menos un curso.' }", $formulario);
        $this->assertStringContainsString("'X-CSRF-TOKEN': this.csrfToken", $formulario);
        $this->assertStringContainsString('this.validarCreacion(evento.target)', $formulario);
        $this->assertStringContainsString("respuesta.headers.get('content-type')", $formulario);
        $this->assertStringContainsString('respuesta.status !== 422', $formulario);
        $this->assertStringContainsString("419: 'La sesión venció. Recargue la página e intente nuevamente.'", $formulario);
        $this->assertStringContainsString('No se pudo conectar con el servidor', $formulario);
        $this->assertStringContainsString('HTTP ${respuesta.status}', $formulario);
        $this->assertStringContainsString('falloValidacion(mensaje)', $formulario);
        $this->assertStringContainsString('errorValidacion', $formulario);
    }

    public function test_el_detalle_del_curso_ya_no_tiene_pestana_examenes(): void
    {
        $pagina = $this->fuente(resource_path('views/pages/curso-detalle.blade.php'));

        $this->assertStringNotContainsString("tab === 'examenes'", $pagina);
        $this->assertStringNotContainsString('partials.examenes-curso', $pagina);
    }

    public function test_la_ruta_deja_de_resolver_los_examenes_server_side(): void
    {
        $rutas = $this->fuente(base_path('routes/web.php'));

        $this->assertStringNotContainsString('ListarExamenesCursoService', $rutas);
        $this->assertStringNotContainsString("'examenes' =>", $rutas);
    }

    public function test_el_selector_de_la_lista_usa_solo_cursos_con_examenes(): void
    {
        $controlador = $this->fuente(app_path('Http/Controllers/ExamenController.php'));
        $servicio = $this->fuente(app_path('Services/Curso/ListarCursosDocenteService.php'));

        $this->assertStringContainsString('->conExamenes((int) $request->user()->id_usuario)', $controlador);
        $this->assertStringContainsString('public function conExamenes(int $idDocente): EloquentCollection', $servicio);
        $this->assertStringContainsString('(int) $curso->examenes_count > 0', $servicio);
    }

    public function test_las_vistas_de_examenes_reciben_todas_las_gestiones_del_docente(): void
    {
        $controlador = $this->fuente(app_path('Http/Controllers/ExamenController.php'));
        $servicio = $this->fuente(app_path('Services/Curso/ListarCursosDocenteService.php'));

        $this->assertStringContainsString('$gestionesPorCurso = $cursos->cursosConGestion($idDocente);', $controlador);
        $this->assertStringContainsString("'gestionesPorCurso' => \$gestionesPorCurso", $controlador);
        $this->assertStringContainsString('public function cursosConGestion(int $idDocente): Collection', $servicio);
        $this->assertStringContainsString("->where('c.sis_doc', \$idDocente)", $servicio);
    }

    public function test_la_lista_de_examenes_tiene_filtro_de_estado(): void
    {
        $lista = $this->fuenteLista();

        $this->assertStringContainsString('filtroEstado', $lista);
        $this->assertStringContainsString('esFinalizado(examen) {', $lista);
        $this->assertStringContainsString("examen?.estado === 'Finalizado'", $lista);
        $this->assertStringContainsString('get examenesFiltrados()', $lista);
        $this->assertStringContainsString('<template x-for="examen in examenesFiltrados"', $lista);
        $this->assertStringContainsString('Programados <span class="ml-1.5" x-text="conteo.programados">', $lista);
        $this->assertStringContainsString('Finalizados <span class="ml-1.5" x-text="conteo.finalizados">', $lista);
        $this->assertStringNotContainsString('>Proximos<', $lista);
        $this->assertStringNotContainsString('>Pasados<', $lista);
        $this->assertStringNotContainsString('busqueda-examen', $lista);
    }

    public function test_las_listas_comparten_solo_lineas_y_tamanos_de_letra(): void
    {
        $clase = 'lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)_minmax(0,1fr)]';
        $lista = $this->fuenteLista();
        $cursos = $this->fuente(resource_path('views/pages/cursos.blade.php'));

        $this->assertStringContainsString($clase, $lista);
        $this->assertStringContainsString($clase, $cursos);
        $this->assertStringContainsString('lg:divide-x lg:divide-default', $lista);
        $this->assertStringContainsString('lg:divide-x lg:divide-default', $cursos);
        $this->assertStringContainsString('text-lg font-semibold text-heading', $lista);
        $this->assertStringContainsString('text-lg font-semibold text-heading', $cursos);
        $this->assertStringContainsString('text-xl sm:text-2xl font-semibold', $cursos);
        // Ingresos y ambientes ya no van en la tarjeta: estan en el detalle.
        $this->assertStringNotContainsString('>Ingresos:<', $lista);
        $this->assertStringNotContainsString('>Ambientes:<', $lista);
        $this->assertStringContainsString('Fecha:', $lista);
        $this->assertStringContainsString('Proximo examen:', $cursos);
        $this->assertStringNotContainsString('Ver curso ›', $cursos);
        $this->assertStringNotContainsString('examen.inscritos', $lista);
        $this->assertStringNotContainsString('examen.incidencias', $lista);
    }

    public function test_los_busquedas_no_dejan_el_directivo_keydown_sin_expresion(): void
    {
        $cursos = $this->fuente(resource_path('views/pages/cursos.blade.php'));
        $auxiliares = $this->fuente(resource_path('views/livewire/auxiliares/asignar-auxiliar.blade.php'));

        $this->assertStringContainsString('@keydown.enter.prevent="void 0"', $cursos);
        $this->assertStringContainsString('@keydown.enter.prevent="void 0"', $auxiliares);
        $this->assertStringNotContainsString('@keydown.enter.prevent />', $auxiliares);
    }
}

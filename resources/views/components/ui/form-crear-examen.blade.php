{{--
    @file    form-crear-examen.blade.php
    @author  Alex Candia <alex.leonar.candia@gmail.com>
    @created 2026-10-05
    @updated 2026-10-10
    @updated 2026-10-12
    @updated 2026-10-24
    @updated 2026-10-25
    @updated 2026-11-04
    @updated 2026-11-09
    @updated 2026-11-14
    @updated 2026-11-19
    @updated 2026-11-27
    @updated 2026-12-08
    @updated 2026-12-23

    @description
    Componente UI Blade reutilizable con el formulario de alta de un examen en
    un curso (tipo, fecha, hora de inicio, duración, ambientes, materiales y
    normas). Lo incrusta la página pages/examen-crear; ya no es un modal, así
    que no se abre ni se cierra: "Cancelar" vuelve a `cancelarUrl`.

    También se incrusta en la pestaña Crear Examen de la página única Exámenes;
    ahí recibe `cursos` y muestra un selector de curso obligatorio, mientras la
    URL de envío se arma con el curso elegido. Las páginas de compatibilidad por
    curso no pasan `cursos`, así que conservan el curso fijo de solo lectura.

    Al crear o editar, el formulario consulta los exámenes del docente antes de
    enviar: si la fecha elegida ya tiene otro examen, abre un aviso con un botón
    principal ("Crear" o "Guardar cambios") y "Cancelar" para confirmar. En la
    edición se compara contra la fecha original y se descarta el propio examen.

    La fecha se escribe dd/mm/aaaa con los separadores colocados a mano (así el
    formato no depende del navegador); las barras se ponen solas y el año en
    curso se completa al terminar el mes, aunque se puede cambiar. La duración son solo dígitos en un
    `type="text"`, para que no aparezcan las flechitas del input number, que en
    móvil se comen medio campo. No hay hora de fin: el examen dura lo que diga
    la duración.

    El formulario tiene, además, el selector de ambientes: un **combobox** cuyo
    input es el buscador y cuya lista (el listbox) se abre al enfocarlo y se va
    filtrando con lo que se escribe. Con la búsqueda vacía están todos los
    ambientes del catálogo, que es lo que se necesita cuando son varios. Al
    tocar una opción se añade a la lista de elegidos, y cada elegido lleva una
    papelera para sacarlo.

    El desplegable va en el flujo y no flotante a propósito: así la lista
    empuja el resto del formulario hacia abajo en vez de taparlo.

    El material permitido y las normas tienen dos mitades cada uno: lo que sale
    del catálogo, en casillas de verificación todas desmarcadas, y lo que la
    persona escribe a mano, en un textarea (un ítem por renglón) con tope de
    300 caracteres que impone el `maxlength`. Las casillas usan un `x-model` que es un array: cada
    una marcada empuja su id y la que se desmarca lo saca.

    Ninguno de los tres bloques lleva contador: la lista de elegidos y los
    propios campos ya dicen cuántos hay, y el contador ocupaba espacio sin
    sumar.

    El catálogo de ambientes lo arma App\Services\Ambiente\ListarAmbientesService
    y viaja en un `<script type="application/json">`, igual que el índice de
    estudiantes de livewire/monitoreo/registrar-incidencia.blade.php: se lee con
    `JSON.parse` sobre `textContent` en vez de incrustarse como atributo, para no
    pelearse con el escapado del HTML. El `termino` de cada ambiente ya viene en
    minúsculas desde el servicio, así que cada tecla solo compara. Los catálogos
    de materiales y de normas no pasan por ese script: los pinta Blade con
    `@foreach`, porque no se filtran en el navegador y no hay nada que buscar.

    El guardado ya está conectado: el formulario hace POST a
    `cursos.examenes.store` y `App\Services\Examen\RegistrarExamenService` escribe
    el examen, los ambientes elegidos en `examen_ambiente`, las normas y los
    materiales del catálogo en `examen_norma` y `examen_material_permitido`, y lo
    escrito a mano en `norma_personalizada` y `material_personalizado`.

    @props([
        'nombreCurso' => null,
        'cursos' => [],
        'tipos' => null,
        'ambientes' => [],
        'materiales' => [],
        'normas' => [],
        'cursoId' => null,
        'cancelarUrl' => null,
        'accionUrl' => null,
        'modo' => 'crear',
        'idPrefijo' => 'crear',
    ])

    @changelog
    - 2026-10-05  [Alex Candia]  feat: creación inicial del componente UI.
    - 2026-10-05  [Alex Candia]  refactor: la fecha pasa a texto dd/mm/aaaa con
      saneo en Alpine (el input date mostraba el formato del navegador), se quita
      la hora de fin —la duración ya la define— y la duración pasa a texto con
      solo dígitos, sin las flechitas del input number.
    - 2026-10-05  [Alex Candia]  feat: selector de ambientes con buscador
      dinámico, lista con scroll y papelera por cada ambiente elegido.
    - 2026-10-05  [Alex Candia]  refactor: el selector pasa a combobox: el input
      es el buscador y la lista es su listbox, que se abre al enfocarlo y se
      filtra mientras se escribe, con navegación por flechas y Enter para elegir.
    - 2026-10-05  [Alex Candia]  feat: casillas del catálogo de material
      permitido, todas desmarcadas, y campo de normas propias con tope de 300
      caracteres. Sin guardado todavía.
    - 2026-10-05  [Alex Candia]  refactor: se quitan los contadores de ambientes
      elegidos y de caracteres escritos en las normas.
    - 2026-10-05  [Alex Candia]  refactor: se saca también el contador de
      materiales marcados.
    - 2026-10-05  [Alex Candia]  feat: campo de materiales personalizados y
      casillas del catálogo de normas, como las de materiales pero a una columna
      porque cada norma es una regla entera. Sin guardado todavía.
    - 2026-10-10  [Valery D. Ortuno P]  feat: marca con asterisco los campos
      obligatorios (Materia, Tipo de examen, Fecha, Hora de inicio, Duración y
      Ambientes).
    - 2026-10-10  [Valery D. Ortuno P]  feat: la materia se muestra como un campo
      de solo lectura con el nombre, sin flechita; cuando un examen tenga varias
      materias se cambia por un selector.
    - 2026-10-10  [Valery D. Ortuno P]  fix: el buscador de ambientes cierra la
      lista al elegir una opcion, en vez de quedar abierta.
    - 2026-10-10  [Valery D. Ortuno P]  feat: los errores de validacion se
      muestran debajo de cada campo en vez de una lista arriba del formulario.
    - 2026-10-10  [Alex Candia]  refactor: la etiqueta pasa a "Fecha" (ya no
      "Fecha de inicio"), los materiales del catálogo van a una sola columna,
      los errores de materiales, normas y personalizados también se muestran, y
      al reabrir el modal se conserva lo escrito en vez de vaciarlo.
    - 2026-10-10  [Alex Candia]  refactor: los textos de ayuda de materiales y
      normas pasan a "Ingrese materiales/normas personalizadas para el examen".
    - 2026-10-10  [Alex Candia]  fix: el estado de error pasa a ser de Alpine.
      Blade escribía los errores en el HTML y viven toda la carga de la página,
      así que al cerrar el modal y volverlo a abrir los campos seguían pintados
      de rojo aunque el error ya era viejo. Ahora el rojo se apaga al cerrar el
      modal y lo escrito se conserva, como ya pasaba con los valores.
    - 2026-10-10  [Alex Candia]  fix: los errores de un item (`materiales.0`)
      también se muestran. El comodín de la directiva de error de Blade no los
      encontraba, porque la clave real trae el índice del item.
    - 2026-10-10  [Alex Candia]  feat: la fecha completa sola el año en curso, la
      hora pasa a texto en formato 24 horas acotado entre 06:45 y 20:15 (la hora
      nunca pasa de 20 y, en el piso y en el tope, los minutos tampoco), y la
      duración solo admite dígitos y tres cifras.
    - 2026-10-10  [Alex Candia]  fix: la fecha acepta el día de un solo dígito.
      Al teclear "9/12" sobraba el dígito y se leía como día 91, que se acotaba a
      31; ahora se arma 09/12.
    - 2026-10-12  [T1]  docs: el ejemplo del índice JSON apunta a
      registrar-incidencia.blade.php (el índice de estudiantes ya no vive en
      buscador-registro.blade.php).
    - 2026-10-24  [Valery D. Ortuno P]  refactor: el componente pasa de
      modal-crear-examen.blade.php a form-crear-examen.blade.php y deja de ser
      un modal: se quitan el fondo, la X y los eventos de abrir/cerrar, para que
      la página pages/examen-crear lo muestre como formulario propio. "Cancelar"
      vuelve a `cancelarUrl` (prop nueva, reemplaza a `abrir`). Los campos, sus
      validaciones y el envío no cambian.
    - 2026-10-24  [Valery D. Ortuno P]  feat: la fecha se lee por tramos
      dia/mes/año: el año en curso se completa al terminar el mes y ahora se
      puede cambiar, borrar ya no repone barras, y el dia o mes de un digito se
      completa con cero al salir del campo. Placeholders: dd/mm/aaaa, 00:00 en
      la hora, 00 en la duración y "Buscar ambiente" sin puntos suspensivos.
    - 2026-10-24  [Valery D. Ortuno P]  fix: "Cancelar" vuelve a la página
      anterior; la URL iba con la directiva js dentro del atributo del
      componente, que Blade no compila, y el clic daba error.
    - 2026-10-24  [Valery D. Ortuno P]  fix: un dia de dos digitos mayor a 31
      se cambia a 31 en vez de partirse en dia y mes (32 quedaba 03/2).
    - 2026-10-24  [Valery D. Ortuno P]  feat: el campo "Materia" pasa a "Curso"
      y muestra el nombre completo del curso (materia y grupo); la prop
      `materia` pasa a `nombreCurso`.
    - 2026-10-24  [Valery D. Ortuno P]  fix: la hora de inicio acepta minutos
      00 (08:00 quedaba en 08:01, porque el piso de los minutos era 1).
    - 2026-10-24  [Valery D. Ortuno P]  feat: "Materiales personalizados" pasa a
      textarea de 3 renglones, igual que "Normas personalizadas"; la duración
      corta a 3 digitos también al pegar, y los textos visibles van sin acentos.
    - 2026-10-25  [Alex Candia]  feat: el formulario acepta una URL de acción con
      el marcador __CURSO__ y escucha el evento curso-seleccionado, para que la
      materia se pueda cambiar sin salir de la página. Manda el curso elegido en
      un campo oculto para recuperarlo si falla la validación.
    - 2026-11-04  [Valery D. Ortuno P]  fix: al corregir un campo se borran su
      rojo y su mensaje (quedaban del último envío y parecía que lo nuevo seguía
      mal); cambiar la fecha borra también el error de la hora. La hora se acota
      entre 06:00 y 22:00 (antes 06:45 y 20:15).
    - 2026-11-05  [Alex Candia]  feat: el formulario se reutiliza en la pestaña
      Editar con `modo` e `idPrefijo`, escucha `editar-examen-datos` y precarga
      los campos sin enviar: el submit queda anulado y el botón solo se muestra.
    - 2026-11-07  [Diego Tejerina]  feat: en modo edición "Guardar cambios" envía
      los campos con PUT a `accionUrl` (que reemplaza `__ID__` con el id que trae
      `editar-examen-datos`). Pinta los errores por campo del 422, avisa el éxito
      ("Examen actualizado con exito") y emite `examen-editado-guardado` (#261).
    - 2026-11-09  [Valery D. Ortuno P]  fix: los atributos de edición del botón de
      guardar pasan de `@if` a ternarios. El `@if` dentro de los atributos de
      `<x-ui.button>` no se compila (los atributos de un componente no admiten
      directivas) y el `@endif` suelto rompía la página de Exámenes.
    - 2026-11-14  [Alex Candia]  feat: en la página única Exámenes el curso se
      elige dentro del formulario. Recibe `cursos`, conserva el curso elegido
      tras un error de validación y mantiene el modo de solo lectura cuando no
      se pasa la lista (páginas de compatibilidad por curso).
    - 2026-11-19  [Valery D. Ortuno P]  feat: si el ambiente buscado no esta en
      la lista se puede agregar (aula, laboratorio o auditorio) y queda elegido;
      los ambientes sugeridos que aun no se usaron en un examen se pueden
      eliminar, con confirmacion. Usa POST y DELETE /api/ambientes.
    - 2026-11-19  [Valery D. Ortuno P]  refactor: se quita eliminar ambientes;
      solo se agregan los que no estan registrados.
    - 2026-11-19  [Valery D. Ortuno P]  style: el boton para quitar un ambiente
      elegido vuelve a ser el icono de papelera (el texto "Descartar" era de
      bb6221b).
    - 2026-11-20  [Valery D. Ortuno P]  fix: no se ofrece agregar un ambiente que
      ya existe aunque este escrito distinto (espacios, guiones, acentos, ceros a
      la izquierda): se avisa cual es y se puede elegir. La busqueda tambien lo
      encuentra escrito asi.
    - 2026-11-27  [Equipo T1]  feat: si la fecha ya tiene otro examen del docente,
      se abre un aviso con "Crear"/"Cancelar" al alta y con "Guardar
      cambios"/"Cancelar" al editar, descartando el propio examen.

    @see  App\Http\Controllers\Api\ExamenDocenteController
    @see  resources/views/pages/examen-crear.blade.php
    @see  App\Enums\TipoExamen
    @see  App\Services\Ambiente\ListarAmbientesService
    @see  App\Services\Material\ListarMaterialesService
    @see  App\Services\Norma\ListarNormasService
    - 2026-11-28  [Valery D. Ortuno P]  fix: aviso de examen el mismo dia sin
      acentos.
    - 2026-12-08  [Valery D. Ortuno P]  fix: "Guardar examen" guarda con un
      solo clic (el envio buscaba el form desde el propio form y fallaba); el
      aviso del mismo dia sale solo si el curso ya tiene otro examen ese dia.
    - 2026-12-23  [Valery D. Ortuno P]  style: en mobile la barra de botones
      (Cancelar / Guardar examen) queda fija abajo al bajar por el formulario.
--}}

@php
    use App\Enums\TipoExamen;
    use App\Services\Examen\RegistrarExamenService;

    $modo = $modo ?? 'crear';
    $idPrefijo = $idPrefijo ?? 'crear';
    $opciones = $tipos ?? TipoExamen::opciones();
    $esEdicion = $modo === 'editar';
    $idIndiceAmbientes = 'indice-ambientes-examen-'.$idPrefijo;

    $opcionesCursos = $cursos ?? [];
    $tieneSelectorCurso = ! $esEdicion && $opcionesCursos !== [];

    $indiceCursos = collect($opcionesCursos)
        ->map(fn (mixed $nombre, mixed $id): array => [
            'id' => (int) $id,
            'nombre' => (string) $nombre,
            'termino' => mb_strtolower((string) $nombre),
        ])
        ->values()
        ->all();

    $porIdCurso = collect($indiceCursos)->keyBy('id');
    $idCursoFijo = (int) ($cursoId ?? 0);

    if ($idCursoFijo > 0 && ! $porIdCurso->has($idCursoFijo)) {
        $fijo = [
            'id' => $idCursoFijo,
            'nombre' => $nombreCurso ?: (string) $idCursoFijo,
            'termino' => mb_strtolower($nombreCurso ?: (string) $idCursoFijo),
        ];
        $indiceCursos[] = $fijo;
        $porIdCurso->put($idCursoFijo, $fijo);
    }

    $idsCursosElegidos = (array) old('cursos', []);
    if ($idsCursosElegidos === [] && $idCursoFijo > 0) {
        $idsCursosElegidos = [(int) old('curso_id', $idCursoFijo)];
    }

    $cursosElegidos = collect($idsCursosElegidos)
        ->map(fn (mixed $id): ?array => $porIdCurso->get((int) $id))
        ->filter()
        ->values()
        ->all();

    $cursoIdInicial = $cursosElegidos[0]['id'] ?? $idCursoFijo;
    $nombreCursoInicial = $nombreCurso ?: ($cursosElegidos[0]['nombre'] ?? '');

    $catalogoAmbientes = collect($ambientes)->keyBy('id');

    $ambientesElegidos = collect((array) old('ambientes', []))
        ->map(fn (mixed $id) => $catalogoAmbientes->get((int) $id))
        ->filter()
        ->values()
        ->all();

    $materialesElegidos = array_map('intval', (array) old('materiales', []));
    $normasElegidas = array_map('intval', (array) old('normas', []));

    $mensajes = collect($errors->messages())
        ->map(fn (array $lista): string => (string) ($lista[0] ?? ''))
        ->filter()
        ->all();

    $claseError = 'bg-danger-soft! border-danger-subtle! text-fg-danger-strong! focus:ring-danger! focus:border-danger!';

    $horaMinima = RegistrarExamenService::HORA_INICIO_MINIMA;
    $horaMaxima = RegistrarExamenService::HORA_INICIO_MAXIMA;

    // El año en curso lo completa el campo solo al terminar el mes; la
    // persona puede cambiarlo si el examen es de otro año.
    $anioActual = (string) now()->year;

    $urlCancelar = $cancelarUrl ?? url()->previous();
    $accionInicial = $accionUrl
        ?? (! $esEdicion && ($cursoId ?? null) !== null ? route('cursos.examenes.store', $cursoId) : '');
@endphp

<div
    x-data="{
        cursos: @js($opcionesCursos),
        cursoId: @js((string) ($cursoIdInicial ?? '')),
        tieneSelectorCurso: @js($tieneSelectorCurso),
        nombreCurso: @js($nombreCursoInicial),
        indiceCursos: @js($indiceCursos),
        cursosElegidos: @js($cursosElegidos),
        busquedaCurso: '',
        listaCursosAbierta: false,
        indiceCursoResaltado: -1,
        modo: @js($modo),
        idPrefijo: @js($idPrefijo),
        accionUrl: @js($accionInicial),
        urlValidarExamenBase: @js(route('api.examenes.validar', ['curso' => '__CURSO__'])),
        // Id del examen que se edita; en el alta no se usa. Lo trae el evento
        // `editar-examen-datos` (datos.id) junto con los campos a precargar.
        examenId: '',
        guardando: false,
        exito: false,
        csrfToken: document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '',
        get urlAccion() {
            return this.accionUrl
                .replace('__CURSO__', this.cursoId)
                .replace('__ID__', this.examenId);
        },
        get urlValidarExamen() {
            return this.urlValidarExamenBase.replace('__CURSO__', this.cursoId);
        },
        get esOtro() {
            return this.tipo === @js(TipoExamen::Otro->value);
        },
        get nombreExamenEnviado() {
            return this.esOtro ? this.nombreExamen.trim() : '';
        },
        tipo: @js(old('tipo_examen', '')),
        nombreExamen: @js(old('nombre_examen', '')),
        fecha: @js(old('fecha', '')),
        horaInicio: @js(old('hora_inicio', '')),
        horaMinima: @js($horaMinima),
        horaMaxima: @js($horaMaxima),
        anioActual: @js($anioActual),
        duracion: @js(old('duracion', '')),
        busquedaAmbiente: '',
        indiceAmbientes: [],
        // Agregar un ambiente que no esta en la lista.
        urlCrearAmbiente: @js(route('api.ambientes.crear')),
        tiposAmbiente: @js(\App\Services\Ambiente\GestionarAmbientesService::TIPOS),
        nuevoAmbienteAbierto: false,
        nuevoAmbienteTipo: 'aula',
        nuevoAmbienteNombre: '',
        guardandoAmbiente: false,
        errorAmbiente: '',
        ambientesElegidos: @js($ambientesElegidos),
        listaAbierta: false,
        indiceResaltado: -1,
        materialesElegidos: @js($materialesElegidos),
        materialesPersonalizados: @js(old('materiales_personalizados', '')),
        normasElegidas: @js($normasElegidas),
        normasPersonalizadas: @js(old('normas_personalizadas', '')),
        errores: @js($mensajes),
        mostrarErrores: @js($mensajes !== []),
        errorValidacion: '',
        // Aviso de fecha repetida, tanto al crear como al editar: compara la
        // fecha elegida con los examenes del docente; el servidor sigue siendo
        // quien valida el guardado.
        urlListaExamenes: @js(route('api.examenes.listar')),
        fechaOriginal: @js(old('fecha', '')),
        confirmando: false,
        confirmacionAceptada: false,
        confirmacionEdicionAceptada: false,
        avisoMismoDia: false,
        mensajeMismoDia: '',

        // El catalogo de ambientes llega en el bloque de script de abajo. `termino` ya
        // viene en minusculas desde el servicio, asi que aca no se normaliza nada.
        init() {
            this.cargarIndiceAmbientes();

            // Al corregir un campo se apaga su error: el rojo y el mensaje son
            // del ultimo envio y, si quedaban, parecia que lo nuevo seguia mal.
            // Lo vuelve a revisar el servidor al guardar. La fecha apaga tambien
            // el de la hora, porque 'hora pasada' depende del dia elegido.
            const camposConError = {
                tipo: ['tipo_examen', 'nombre_examen'],
                nombreExamen: ['nombre_examen'],
                fecha: ['fecha', 'hora_inicio'],
                horaInicio: ['hora_inicio'],
                duracion: ['duracion'],
                cursosElegidos: ['cursos'],
                ambientesElegidos: ['ambientes'],
                materialesElegidos: ['materiales'],
                materialesPersonalizados: ['materiales_personalizados'],
                normasElegidas: ['normas'],
                normasPersonalizadas: ['normas_personalizadas'],
            };

            Object.entries(camposConError).forEach(([propiedad, campos]) => {
                this.$watch(propiedad, () => {
                    this.limpiarErrores(campos);
                    // Tocar un campo tras guardar oculta el aviso de exito: lo
                    // guardado ya no coincide del todo con lo que se ve. Tambien
                    // invalida una confirmacion de fecha ya aceptada.
                    this.exito = false;
                    this.confirmacionAceptada = false;
                    this.confirmacionEdicionAceptada = false;
                });
            });
        },

        cursosVisibles() {
            const termino = this.busquedaCurso.trim().toLowerCase();
            const elegidos = this.cursosElegidos.map((curso) => curso.id);

            return this.indiceCursos.filter((curso) =>
                !elegidos.includes(curso.id) && curso.termino.indexOf(termino) !== -1
            );
        },

        agregarCurso(id) {
            const curso = this.indiceCursos.find((item) => item.id === Number(id));

            if (! curso || this.cursosElegidos.some((item) => item.id === curso.id)) {
                return;
            }

            this.cursosElegidos = this.cursosElegidos.concat(curso);
            this.cursoId = String(curso.id);
            this.nombreCurso = curso.nombre;
            this.busquedaCurso = '';
            this.indiceCursoResaltado = -1;
            this.listaCursosAbierta = false;
        },

        quitarCurso(id) {
            this.cursosElegidos = this.cursosElegidos.filter((curso) => curso.id !== Number(id));

            const primero = this.cursosElegidos[0] ?? null;

            this.cursoId = primero ? String(primero.id) : '';
            this.nombreCurso = primero ? primero.nombre : '';
        },

        moverResaltadoCurso(paso) {
            const total = this.cursosVisibles().length;

            if (total === 0) {
                this.indiceCursoResaltado = -1;

                return;
            }

            this.listaCursosAbierta = true;
            this.indiceCursoResaltado = (this.indiceCursoResaltado + paso + total) % total;
        },

        elegirResaltadoCurso() {
            const curso = this.cursosVisibles()[this.indiceCursoResaltado];

            if (curso) {
                this.agregarCurso(curso.id);
            }
        },

        cargarIndiceAmbientes() {
            const ambientes = document.getElementById('{{ $idIndiceAmbientes }}');

            this.indiceAmbientes = ambientes ? JSON.parse(ambientes.textContent) : [];
        },

        // La fecha del formulario va en dd/mm/aaaa; el listado de examenes
        // devuelve la fecha de la base en aaaa-mm-dd.
        fechaIso() {
            const partes = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(this.fecha.trim());

            return partes ? `${partes[3]}-${partes[2]}-${partes[1]}` : '';
        },

        // Consulta los examenes del docente. En edicion se descarta el examen
        // que se esta modificando para que su propia fecha no dispare el aviso.
        // Si la consulta falla, se deja pasar: el servidor vuelve a validar y no
        // se bloquea el formulario por un problema de red.
        async hayExamenEnFecha(fecha, idExcluido = null) {
            this.confirmando = true;
            const cursos = this.idsCursosDelExamen();

            try {
                const respuesta = await fetch(this.urlListaExamenes, {
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin',
                });

                if (! respuesta.ok) {
                    return false;
                }

                const cuerpo = await respuesta.json().catch(() => ({}));

                // Solo cuenta si el otro examen es de alguno de estos cursos.
                return (cuerpo.datos ?? []).some((examen) =>
                    String(examen.fecha ?? '').slice(0, 10) === fecha
                    && String(examen.id ?? '') !== String(idExcluido ?? '')
                    && (examen.cursos ?? []).some((curso) => cursos.includes(Number(curso.id)))
                );
            } catch (error) {
                return false;
            } finally {
                this.confirmando = false;
            }
        },

        // Cursos del examen que se crea o edita (los elegidos, o el del curso).
        idsCursosDelExamen() {
            if (this.tieneSelectorCurso && this.cursosElegidos.length > 0) {
                return this.cursosElegidos.map((curso) => Number(curso.id));
            }

            return [Number(this.cursoId)];
        },
        cursoValido() {
            if (! /^\d+$/.test(String(this.cursoId)) || Number(this.cursoId) <= 0) {
                return false;
            }

            return ! this.tieneSelectorCurso || this.cursosElegidos.length > 0;
        },
        falloValidacion(mensaje) {
            this.errores = {};
            this.mostrarErrores = false;
            this.errorValidacion = mensaje;
            this.exito = false;

            return false;
        },
        // El alta se frena solo cuando ya hay otro examen ese dia.
        async confirmarCreacion(evento) {
            evento.preventDefault();

            if (this.confirmacionAceptada || this.confirmando || this.avisoMismoDia) {
                return;
            }

            this.errorValidacion = '';
            this.confirmando = true;

            try {
                if (! this.cursoValido()) {
                    this.errores = { cursos: 'Seleccione al menos un curso.' };
                    this.mostrarErrores = true;
                    this.exito = false;

                    return;
                }

                if (! await this.validarCreacion(evento.target)) {
                    return;
                }

                const fecha = this.fechaIso();

                if (fecha !== '' && await this.hayExamenEnFecha(fecha)) {
                    this.mensajeMismoDia = `Este curso ya tiene un examen programado para el ${this.fecha}. ¿Esta seguro de crear otro examen para ese dia?`;
                    this.avisoMismoDia = true;

                    return;
                }

                this.enviarCreacion();
            } finally {
                this.confirmando = false;
            }
        },
        async validarCreacion(formulario) {
            let respuesta;

            try {
                respuesta = await fetch(this.urlValidarExamen, {
                    method: 'POST',
                    body: new FormData(formulario),
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });
            } catch {
                return this.falloValidacion('No se pudo conectar con el servidor. Recargue la página e intente nuevamente.');
            }

            if (respuesta.ok) {
                this.errores = {};
                this.mostrarErrores = false;
                this.errorValidacion = '';

                return true;
            }

            const generico = `No se pudo validar el examen (HTTP ${respuesta.status}). Intente nuevamente.`;
            const mensajes = {
                401: 'La sesión venció. Inicie sesión nuevamente.',
                403: 'No tiene permisos para crear exámenes en este curso.',
                404: 'El curso seleccionado no existe.',
                419: 'La sesión venció. Recargue la página e intente nuevamente.',
            };

            if (respuesta.status !== 422 && mensajes[respuesta.status]) {
                return this.falloValidacion(mensajes[respuesta.status]);
            }

            if (! (respuesta.headers.get('content-type') ?? '').includes('application/json')) {
                return this.falloValidacion(generico);
            }

            const cuerpo = await respuesta.json().catch(() => ({}));

            if (respuesta.status !== 422) {
                return this.falloValidacion(typeof cuerpo?.message === 'string' && cuerpo.message !== ''
                    ? cuerpo.message
                    : generico);
            }

            const errores = Object.fromEntries(
                Object.entries(cuerpo?.errors ?? {}).map(([campo, mensajes]) => [
                    campo,
                    Array.isArray(mensajes) ? (mensajes[0] ?? '') : String(mensajes),
                ]),
            );

            if (Object.keys(errores).length === 0) {
                return this.falloValidacion(typeof cuerpo?.message === 'string' && cuerpo.message !== ''
                    ? cuerpo.message
                    : 'No se pudo validar el examen. Intente nuevamente.');
            }

            this.errores = errores;
            this.mostrarErrores = true;
            this.errorValidacion = '';
            this.exito = false;

            return false;
        },

        // Confirmacion del aviso en modo edicion: reanuda guardar() con la
        // bandera puesta para que vuelva a preguntar.
        confirmarEdicion() {
            this.avisoMismoDia = false;
            this.confirmacionEdicionAceptada = true;
            this.guardar();
        },

        // Envio definitivo: el formulario ya se valido, asi que se envia de una
        // sola vez sin volver a pasar por el handler que abriria el aviso.
        enviarCreacion() {
            this.avisoMismoDia = false;
            this.confirmacionAceptada = true;

            // $refs y no $el: aqui $el es el propio form (o el boton del
            // aviso) y no encontraba el formulario, por eso habia que
            // presionar dos veces.
            const formulario = this.$refs.formulario;

            if (! formulario) {
                this.confirmacionAceptada = false;

                return;
            }

            if (typeof formulario.reportValidity === 'function' && ! formulario.reportValidity()) {
                this.confirmacionAceptada = false;

                return;
            }

            HTMLFormElement.prototype.submit.call(formulario);
        },

        // Precarga el formulario con lo que devuelve el endpoint de edicion.
        // Los ids se convierten a numero porque los valores de los checkbox y
        // del catalogo viajan como texto en el HTML.
        cargarEdicion(datos) {
            if (! this.indiceAmbientes.length) {
                this.cargarIndiceAmbientes();
            }

            this.examenId = datos.id ?? '';
            this.exito = false;
            this.cursoId = datos.curso_id ?? this.cursoId;
            this.nombreCurso = datos.curso_nombre ?? this.nombreCurso;
            this.tipo = datos.tipo_examen ?? '';
            this.nombreExamen = datos.nombre_examen ?? '';
            this.fechaOriginal = datos.fecha ?? '';
            this.confirmacionAceptada = false;
            this.confirmacionEdicionAceptada = false;
            this.avisoMismoDia = false;
            this.fecha = datos.fecha ?? '';
            this.horaInicio = datos.hora_inicio ?? '';
            this.duracion = datos.duracion === null || datos.duracion === undefined
                ? ''
                : String(datos.duracion);

            this.ambientesElegidos = (datos.ambientes ?? [])
                .map((id) => this.indiceAmbientes.find((ambiente) => Number(ambiente.id) === Number(id)))
                .filter(Boolean);

            this.materialesElegidos = (datos.materiales ?? []).map(Number);
            this.normasElegidas = (datos.normas ?? []).map(Number);
            this.materialesPersonalizados = datos.materiales_personalizados ?? '';
            this.normasPersonalizadas = datos.normas_personalizadas ?? '';

            this.errores = {};
            this.mostrarErrores = false;
        },

        // Guarda los cambios del examen editado (Task #261). En modo edicion el
        // submit del formulario esta anulado, asi que el envio va por aca con
        // fetch PUT: el endpoint responde JSON y hay que mostrar el exito o
        // repintar los errores por campo sin recargar la pagina.
        async guardar() {
            if (this.guardando || this.confirmando || this.avisoMismoDia || this.examenId === '') {
                return;
            }

            if (! this.confirmacionEdicionAceptada) {
                const fecha = this.fechaIso();

                if (fecha !== '' && this.fecha !== this.fechaOriginal
                    && await this.hayExamenEnFecha(fecha, this.examenId)) {
                    this.mensajeMismoDia = `Este curso ya tiene un examen programado para el ${this.fecha}. ¿Esta seguro de guardar el examen en ese dia?`;
                    this.avisoMismoDia = true;

                    return;
                }

                this.confirmacionEdicionAceptada = true;
            }

            this.guardando = true;
            this.exito = false;

            try {
                const respuesta = await fetch(this.urlAccion, {
                    method: 'PUT',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify(this.cargaUtil()),
                });

                const cuerpo = await respuesta.json().catch(() => ({}));

                if (respuesta.status === 422) {
                    // Laravel devuelve {errors: {campo: [mensajes]}}; el
                    // formulario guarda un mensaje por campo.
                    this.errores = Object.fromEntries(
                        Object.entries(cuerpo.errors ?? {}).map(([campo, lista]) => [campo, lista[0]])
                    );
                    this.mostrarErrores = true;

                    return;
                }

                if (! respuesta.ok) {
                    this.errores = { general: cuerpo.message || 'No se pudieron guardar los cambios.' };
                    this.mostrarErrores = true;

                    return;
                }

                this.errores = {};
                this.mostrarErrores = false;
                this.exito = true;
                this.fechaOriginal = this.fecha;
                this.confirmacionEdicionAceptada = false;

                // El listado de la pestana filtra por fecha/hora futuras y arma
                // las etiquetas: que se refresque para reflejar lo guardado.
                window.dispatchEvent(new CustomEvent('examen-editado-guardado', {
                    detail: { id: this.examenId },
                }));
            } catch (error) {
                this.errores = { general: 'No se pudo conectar con el servidor.' };
                this.mostrarErrores = true;
            } finally {
                this.guardando = false;
            }
        },

        // Campos que viajan al backend, con los mismos nombres que valida
        // UpdateExamenRequest (los mismos del alta).
        cargaUtil() {
            return {
                tipo_examen: this.tipo,
                nombre_examen: this.nombreExamenEnviado,
                fecha: this.fecha,
                hora_inicio: this.horaInicio,
                duracion: this.duracion,
                ambientes: this.ambientesElegidos.map((ambiente) => ambiente.id),
                materiales: this.materialesElegidos,
                normas: this.normasElegidas,
                materiales_personalizados: this.materialesPersonalizados,
                normas_personalizadas: this.normasPersonalizadas,
            };
        },

        // Quita los errores de esos campos, tambien los de sus items
        // (`materiales.0` es de `materiales`).
        limpiarErrores(campos) {
            this.errores = Object.fromEntries(
                Object.entries(this.errores).filter(([clave]) =>
                    ! campos.some((campo) => clave === campo || clave.startsWith(campo + '.'))
                )
            );
        },

        // Mensaje de error de un campo, o cadena vacia si no hay. Se mira tambien
        // dentro de los items: `materiales.0` cuenta para `materiales`. La
        // directiva de error de Blade con comodin no las encontraba, porque la
        // clave real trae el indice del item.
        errorDe(campo) {
            if (! this.mostrarErrores) {
                return '';
            }

            if (this.errores[campo]) {
                return this.errores[campo];
            }

            const conIndice = Object.keys(this.errores)
                .find((clave) => clave.startsWith(campo + '.'));

            return conIndice ? this.errores[conIndice] : '';
        },

        todosLosErrores() {
            if (! this.mostrarErrores && this.errorValidacion === '') {
                return [];
            }

            const mensajes = this.errorValidacion !== '' ? [this.errorValidacion] : [];

            return [...new Set([...mensajes, ...Object.values(this.errores)].filter(
                (mensaje) => typeof mensaje === 'string' && mensaje !== ''
            ))];
        },

        // Clases de error del campo, o nada si no hay.
        claseErrorDe(campo) {
            return this.errorDe(campo) ? '{{ $claseError }}' : '';
        },
        // La fecha se lee por tramos (dia/mes/año). Las barras se ponen solas
        // al completar el dia y el mes, y el año en curso se escribe solo al
        // terminar el mes; despues se puede cambiar. Al borrar no se reponen
        // barras ni año, para que la tecla de borrar no quede trabada.
        sanearFecha(evento) {
            const borrando = String(evento?.inputType ?? '').startsWith('delete');
            const partes = this.fecha.split('/');
            let dia;
            let mes;
            let anio;

            if (partes.length >= 3) {
                dia = partes[0].replace(/\D/g, '');
                mes = partes[1].replace(/\D/g, '');
                anio = partes.slice(2).join('').replace(/\D/g, '').slice(0, 4);
            } else {
                // Todavia no hay segunda barra: se lee como ddmm corrido.
                const digitos = this.fecha.replace(/\D/g, '');
                dia = digitos.slice(0, 2);
                mes = digitos.slice(2, 4);
                anio = digitos.slice(4, 8);
            }

            // Lo que sobra del dia pasa al mes (se siguio escribiendo en el tramo).
            if (dia.length > 2) {
                mes = dia.slice(2) + mes;
                dia = dia.slice(0, 2);
            }

            // Un primer digito que ya no admite otro (4 a 9 en el dia, 2 a 9 en
            // el mes) se completa con cero al instante: '9' es 09. Un dia de dos
            // digitos mayor a 31 no se parte: acotar() lo deja en 31 (HU 11).
            if (dia.length === 1 && parseInt(dia, 10) > 3) {
                dia = '0' + dia;
            }

            mes = mes.slice(0, 2);

            if (mes.length === 1 && parseInt(mes, 10) > 1) {
                mes = '0' + mes;
            }

            dia = this.acotar(dia, 31);
            mes = this.acotar(mes, 12);

            // El año en curso entra solo cuando se acaba de completar el mes
            // (aun no habia segunda barra); si la persona borra el año para
            // escribir otro, no se le vuelve a poner.
            if (! borrando && mes.length === 2 && anio === '' && partes.length < 3) {
                anio = this.anioActual;
            }

            let texto = dia;

            if (mes !== '' || (dia.length === 2 && ! borrando) || partes.length >= 2) {
                texto += '/' + mes;
            }

            if (anio !== '' || (mes.length === 2 && ! borrando) || partes.length >= 3) {
                texto += '/' + anio;
            }

            this.fecha = texto;
        },

        // Al salir del campo, un dia o un mes de un solo digito se completa
        // con cero (1/3 -> 01/03), que es el formato que valida el servidor,
        // y si quedo sin año se pone el año en curso.
        completarFecha() {
            if (this.fecha.replace(/\D/g, '') === '') {
                this.fecha = '';

                return;
            }

            const [dia = '', mes = '', anio = ''] = this.fecha.split('/');
            const conCero = (tramo) => tramo.length === 1 && tramo !== '0' ? '0' + tramo : tramo;

            // Sin mes no hay nada que completar: se deja como esta y la
            // validacion avisa que la fecha no es valida.
            if (mes === '') {
                return;
            }

            this.fecha = conCero(dia) + '/' + conCero(mes) + '/' + (anio !== '' ? anio : this.anioActual);
        },

        sanearHora() {
            const digitos = this.horaInicio.replace(/\D/g, '').slice(0, 4);

            if (digitos.length < 2) {
                this.horaInicio = digitos;

                return;
            }

            const [horaMinima, minutoMinimo] = this.horaMinima.split(':');
            const [horaMaxima, minutoMaximo] = this.horaMaxima.split(':');
            // La hora se acota apenas se escriben sus dos digitos, no al
            // tercero: escribir 21 tiene que volverse 20 en el momento.
            const hora = this.acotar(digitos.slice(0, 2), parseInt(horaMaxima, 10), parseInt(horaMinima, 10));

            if (digitos.length === 2) {
                this.horaInicio = hora;

                return;
            }

            // Los minutos van de 00 a 59: con piso 1 era imposible poner una
            // hora en punto (08:00 quedaba en 08:01).
            let minimo = 0;
            let maximo = 59;

            if (hora === horaMinima) {
                minimo = parseInt(minutoMinimo, 10);
            }

            if (hora === horaMaxima) {
                maximo = parseInt(minutoMaximo, 10);
            }

            this.horaInicio = hora + ':' + this.acotar(digitos.slice(2, 4), maximo, minimo);
        },

        // Limita un grupo de dos digitos al rango [minimo, maximo], y solo
        // cuando ya esta completo: mientras se escribe, el grupo queda como esta.
        acotar(grupo, maximo, minimo = 1) {
            if (grupo.length < 2) {
                return grupo;
            }

            const numero = Math.min(Math.max(parseInt(grupo, 10) || minimo, minimo), maximo);

            return String(numero).padStart(2, '0');
        },

        sanearDuracion(campo) {
            // Tres digitos como tope de escritura (tambien al pegar); el maximo
            // de 300 minutos lo avisa la validacion al guardar.
            const digitos = this.duracion.replace(/\D/g, '').slice(0, 3);

            this.duracion = digitos;

            if (campo && campo.value !== digitos) {
                campo.value = digitos;
            }
        },

        ambientesVisibles() {
            const termino = this.busquedaAmbiente.trim().toLowerCase();
            const clave = this.claveAmbiente(termino);
            const elegidos = this.ambientesElegidos.map((ambiente) => ambiente.id);

            // Tambien encuentra lo escrito con otros espacios o guiones
            // (aula 692 a encuentra Aula 692A).
            return this.indiceAmbientes.filter((ambiente) =>
                !elegidos.includes(ambiente.id)
                && (ambiente.termino.indexOf(termino) !== -1 || this.claveAmbiente(ambiente.nombre).indexOf(clave) !== -1)
            );
        },

        // Misma regla que GestionarAmbientesService::clave(): minusculas, sin
        // acentos, sin espacios ni guiones y sin ceros a la izquierda.
        claveAmbiente(texto) {
            return String(texto || '')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLowerCase()
                .replace(/[\s-]+/g, '')
                .replace(/\d+/g, (numero) => numero.replace(/^0+(?=\d)/, ''));
        },

        // Ambiente ya registrado con ese nombre (escrito igual o distinto).
        ambienteExistente(nombre) {
            const clave = this.claveAmbiente(nombre);

            return clave === '' ? null : (this.indiceAmbientes.find((ambiente) => this.claveAmbiente(ambiente.nombre) === clave) || null);
        },

        // Se ofrece agregar solo si lo buscado no es un ambiente registrado.
        puedeAgregarAmbiente() {
            const termino = this.busquedaAmbiente.trim();

            return termino !== '' && this.ambienteExistente(termino) === null;
        },

        // El nuevo ambiente que se esta escribiendo ya existe.
        nuevoAmbienteRepetido() {
            const nombre = this.nombreNuevoAmbiente();

            return nombre === '' ? null : this.ambienteExistente(nombre);
        },

        elegirRepetido() {
            const repetido = this.nuevoAmbienteRepetido();

            if (repetido) {
                this.agregarAmbiente(repetido.id);
                this.nuevoAmbienteAbierto = false;
                this.nuevoAmbienteNombre = '';
            }
        },

        nombreNuevoAmbiente() {
            const identificador = this.nuevoAmbienteNombre.trim().replace(/\s+/g, ' ');

            return identificador === '' ? '' : this.tiposAmbiente[this.nuevoAmbienteTipo] + ' ' + identificador;
        },

        // Si lo buscado empieza con el tipo (por ejemplo laboratorio 3) se
        // separa: el tipo va al selector y el resto al identificador.
        abrirNuevoAmbiente() {
            const texto = this.busquedaAmbiente.trim().replace(/\s+/g, ' ');
            const [primera, ...resto] = texto.split(' ');
            const tipo = Object.keys(this.tiposAmbiente).find((clave) => clave === (primera || '').toLowerCase());

            this.nuevoAmbienteTipo = tipo || 'aula';
            this.nuevoAmbienteNombre = tipo ? resto.join(' ') : texto;
            this.errorAmbiente = '';
            this.nuevoAmbienteAbierto = true;
            this.listaAbierta = false;
            this.$nextTick(() => document.getElementById(this.idPrefijo + '_nuevo_ambiente_nombre')?.focus());
        },

        cerrarNuevoAmbiente() {
            this.nuevoAmbienteAbierto = false;
            this.errorAmbiente = '';
        },

        async guardarAmbiente() {
            if (this.guardandoAmbiente || this.nombreNuevoAmbiente() === '' || this.nuevoAmbienteRepetido()) {
                return;
            }

            this.guardandoAmbiente = true;
            this.errorAmbiente = '';

            try {
                const respuesta = await fetch(this.urlCrearAmbiente, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ tipo: this.nuevoAmbienteTipo, nombre: this.nuevoAmbienteNombre }),
                });
                const cuerpo = await respuesta.json().catch(() => ({}));

                if (! respuesta.ok) {
                    const errores = cuerpo?.errors || {};
                    this.errorAmbiente = errores.nombre?.[0] || errores.tipo?.[0] || cuerpo?.message || 'No se pudo agregar el ambiente.';

                    return;
                }

                const nuevo = cuerpo.datos;
                this.indiceAmbientes = this.indiceAmbientes
                    .concat(nuevo)
                    .sort((a, b) => a.nombre.localeCompare(b.nombre, 'es', { numeric: true }));
                this.agregarAmbiente(nuevo.id);
                this.nuevoAmbienteAbierto = false;
                this.nuevoAmbienteNombre = '';
            } catch (error) {
                this.errorAmbiente = 'No se pudo conectar con el servidor.';
            } finally {
                this.guardandoAmbiente = false;
            }
        },

        agregarAmbiente(id) {
            const ambiente = this.indiceAmbientes.find((item) => item.id === id);

            if (! ambiente || this.ambientesElegidos.some((item) => item.id === id)) {
                return;
            }

            this.ambientesElegidos = this.ambientesElegidos.concat(ambiente);
            this.busquedaAmbiente = '';
            this.indiceResaltado = -1;
            this.listaAbierta = false;
        },

        quitarAmbiente(id) {
            this.ambientesElegidos = this.ambientesElegidos.filter((ambiente) => ambiente.id !== id);
        },

        moverResaltado(paso) {
            const total = this.ambientesVisibles().length;

            if (total === 0) {
                this.indiceResaltado = -1;

                return;
            }

            this.listaAbierta = true;
            this.indiceResaltado = (this.indiceResaltado + paso + total) % total;
        },
        elegirResaltado() {
            const ambiente = this.ambientesVisibles()[this.indiceResaltado];

            if (! ambiente) {
                // Enter sin sugerencia elegida: ofrece agregar lo buscado.
                if (this.puedeAgregarAmbiente()) {
                    this.abrirNuevoAmbiente();
                }

                return;
            }

            this.agregarAmbiente(ambiente.id);
        }
    }"
    @if ($esEdicion)
        x-on:editar-examen-datos.window="cargarEdicion($event.detail)"
    @endif
    class="w-full"
>
    <form method="POST" x-bind:action="urlAccion" x-ref="formulario"
        @if ($esEdicion)
            x-on:submit.prevent
        @else
            x-on:submit="confirmarCreacion($event)"
        @endif
    >
        @csrf
        <input type="hidden" name="curso_id" x-bind:value="cursoId">
        @if ($tieneSelectorCurso)
            <template x-for="curso in cursosElegidos" :key="'envio_curso_' + curso.id">
                <input type="hidden" name="cursos[]" :value="curso.id" />
            </template>
        @endif

    <div class="space-y-4 py-4">
        @if ($tieneSelectorCurso)
            <div @click.outside="listaCursosAbierta = false">
                <label for="{{ $idPrefijo }}_busqueda_curso" class="block mb-2.5 text-sm font-medium text-heading">
                    Cursos <span class="text-fg-danger-strong" aria-hidden="true">*</span>
                </label>

                <input type="text" id="{{ $idPrefijo }}_busqueda_curso"
                       role="combobox"
                       aria-autocomplete="list"
                       aria-controls="{{ $idPrefijo }}_lista-cursos"
                       :aria-expanded="listaCursosAbierta"
                       autocomplete="off"
                       x-model="busquedaCurso"
                       @click="listaCursosAbierta = true"
                       @input="listaCursosAbierta = true; indiceCursoResaltado = -1"
                       @keydown.down.prevent="moverResaltadoCurso(1)"
                       @keydown.up.prevent="moverResaltadoCurso(-1)"
                       @keydown.enter.prevent="elegirResaltadoCurso()"
                       @keydown.escape="listaCursosAbierta = false"
                       placeholder="Buscar curso"
                       x-bind:class="claseErrorDe('cursos')"
                       x-bind:aria-invalid="errorDe('cursos') ? 'true' : null"
                       class="block w-full p-3 border border-default-medium bg-neutral-secondary-medium text-heading text-sm rounded-base focus:ring-brand focus:border-brand shadow-xs placeholder:text-body" />

                <p class="mt-1.5 text-xs text-body">Puedes elegir varios cursos; el examen se compartira con todos.</p>

                <ul id="{{ $idPrefijo }}_lista-cursos" role="listbox" aria-label="Cursos disponibles"
                    x-show="listaCursosAbierta" x-cloak
                    class="mt-2 max-h-40 overflow-y-auto rounded-base border border-default divide-y divide-default">
                    <template x-for="(curso, posicion) in cursosVisibles()" :key="curso.id">
                        <li>
                            <button type="button" role="option"
                                    :aria-selected="posicion === indiceCursoResaltado"
                                    @click="agregarCurso(curso.id)"
                                    class="flex w-full items-center justify-between gap-2 px-3 py-2.5 text-start text-sm hover:bg-neutral-secondary-medium focus:outline-none focus:ring-2 focus:ring-brand-medium"
                                    :class="posicion === indiceCursoResaltado ? 'bg-neutral-secondary-medium text-heading' : 'text-body'">
                                <span class="min-w-0 flex-1 overflow-x-auto whitespace-nowrap text-start" x-text="curso.nombre"></span>
                                <svg class="w-4 h-4 shrink-0 text-fg-brand" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m7-7H5"/></svg>
                            </button>
                        </li>
                    </template>

                    <li x-show="cursosVisibles().length === 0" class="px-3 py-2.5 text-sm text-body">
                        No hay cursos que coincidan con la busqueda.
                    </li>
                </ul>

                <ul class="mt-3 flex flex-col gap-2">
                    <template x-for="curso in cursosElegidos" :key="curso.id">
                        <li class="flex items-center justify-between gap-2 px-3 py-2 rounded-base border border-default bg-neutral-secondary-soft">
                            <span class="min-w-0 flex-1 overflow-x-auto whitespace-nowrap text-sm text-heading" x-text="curso.nombre"></span>
                            <button type="button" @click="quitarCurso(curso.id)"
                                    class="shrink-0 inline-flex items-center justify-center w-9 h-9 rounded-base text-body hover:text-fg-danger hover:bg-neutral-secondary-medium focus:outline-none focus:ring-2 focus:ring-danger-medium"
                                    :aria-label="'Quitar ' + curso.nombre" title="Quitar curso">
                                <svg class="w-4 h-4" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0 1 16.138 21H7.862a2 2 0 0 1-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 0 0-1-1H10a1 1 0 0 0-1 1v3M4 7h16"/></svg>
                                <span class="sr-only" x-text="'Quitar ' + curso.nombre"></span>
                            </button>
                        </li>
                    </template>
                </ul>

                <p x-show="errorDe('cursos')" x-text="errorDe('cursos')"
                   class="mt-1 text-sm text-fg-danger-strong"></p>
            </div>
        @else
            <x-ui.input
                label="Curso"
                id="{{ $idPrefijo }}_curso_examen"
                name="nombre_curso"
                :value="$nombreCursoInicial"
                x-bind:value="nombreCurso"
                readonly
                required
                class="cursor-default"
            />
        @endif

        <x-ui.select
            label="Tipo de examen"
            id="{{ $idPrefijo }}_tipo_examen"
            name="tipo_examen"
            x-model="tipo"
            :options="$opciones"
            placeholder="Selecciona un tipo"
            x-bind:class="claseErrorDe('tipo_examen')"
            x-bind:aria-invalid="errorDe('tipo_examen') ? 'true' : null"
            required
        />
        <p x-show="errorDe('tipo_examen')" x-text="errorDe('tipo_examen')"
           class="mt-1 text-sm text-fg-danger-strong"></p>

        <div x-show="esOtro" x-cloak>
            <x-ui.input
                label="Nombre del examen"
                id="{{ $idPrefijo }}_nombre_examen"
                name="nombre_examen"
                x-model="nombreExamen"
                maxlength="100"
                placeholder="Escriba el nombre del examen"
                x-bind:required="esOtro"
                x-bind:disabled="! esOtro"
                x-bind:class="claseErrorDe('nombre_examen')"
                x-bind:aria-invalid="errorDe('nombre_examen') ? 'true' : null"
            />
            <p x-show="errorDe('nombre_examen')" x-text="errorDe('nombre_examen')"
               class="mt-1 text-sm text-fg-danger-strong"></p>
        </div>

        <x-ui.input
            label="Fecha"
            id="{{ $idPrefijo }}_fecha_examen"
            name="fecha"
            type="text"
            placeholder="dd/mm/aaaa"
            inputmode="numeric"
            x-model="fecha"
            @input="sanearFecha($event)"
            @blur="completarFecha()"
            x-bind:class="claseErrorDe('fecha')"
            x-bind:aria-invalid="errorDe('fecha') ? 'true' : null"
            required
        />
        <p x-show="errorDe('fecha')" x-text="errorDe('fecha')"
           class="mt-1 text-sm text-fg-danger-strong"></p>

        <x-ui.input
            label="Hora de inicio"
            id="{{ $idPrefijo }}_hora_inicio_examen"
            name="hora_inicio"
            type="text"
            inputmode="numeric"
            maxlength="5"
            placeholder="00:00"
            x-model="horaInicio"
            @input="sanearHora()"
            x-bind:class="claseErrorDe('hora_inicio')"
            x-bind:aria-invalid="errorDe('hora_inicio') ? 'true' : null"
            required
        />
        <p x-show="errorDe('hora_inicio')" x-text="errorDe('hora_inicio')"
           class="mt-1 text-sm text-fg-danger-strong"></p>

        <x-ui.input
            label="Duracion (minutos)"
            id="{{ $idPrefijo }}_duracion_examen"
            name="duracion"
            type="text"
            inputmode="numeric"
            pattern="[0-9]*"
            maxlength="3"
            placeholder="00"
            x-model="duracion"
            @input="sanearDuracion($event.target)"
            x-bind:class="claseErrorDe('duracion')"
            x-bind:aria-invalid="errorDe('duracion') ? 'true' : null"
            required
        />
        <p x-show="errorDe('duracion')" x-text="errorDe('duracion')"
           class="mt-1 text-sm text-fg-danger-strong"></p>
        <div @click.outside="listaAbierta = false">
            <label for="{{ $idPrefijo }}_busqueda_ambiente" class="block mb-2.5 text-sm font-medium text-heading">
                Ambientes <span class="text-fg-danger-strong" aria-hidden="true">*</span>
            </label>

            <input type="text" id="{{ $idPrefijo }}_busqueda_ambiente"
                   role="combobox"
                   aria-autocomplete="list"
                   aria-controls="{{ $idPrefijo }}_lista-ambientes"
                   :aria-expanded="listaAbierta"
                   autocomplete="off"
                   x-model="busquedaAmbiente"
                   @click="listaAbierta = true"
                   @input="listaAbierta = true; indiceResaltado = -1"
                   @keydown.down.prevent="moverResaltado(1)"
                   @keydown.up.prevent="moverResaltado(-1)"
                   @keydown.enter.prevent="elegirResaltado()"
                   @keydown.escape="listaAbierta = false"
                   placeholder="Buscar ambiente"
                   x-bind:class="claseErrorDe('ambientes')"
                   x-bind:aria-invalid="errorDe('ambientes') ? 'true' : null"
                   class="block w-full p-3 border border-default-medium bg-neutral-secondary-medium text-heading text-sm rounded-base focus:ring-brand focus:border-brand shadow-xs placeholder:text-body" />

            <ul id="{{ $idPrefijo }}_lista-ambientes" role="listbox" aria-label="Ambientes disponibles"
                x-show="listaAbierta" x-cloak
                class="mt-2 max-h-40 overflow-y-auto rounded-base border border-default divide-y divide-default">
                <template x-for="(ambiente, posicion) in ambientesVisibles()" :key="ambiente.id">
                    <li>
                        <button type="button" role="option"
                                :aria-selected="posicion === indiceResaltado"
                                @click="agregarAmbiente(ambiente.id)"
                                class="flex w-full items-center justify-between gap-2 px-3 py-2.5 text-start text-sm hover:bg-neutral-secondary-medium focus:outline-none focus:ring-2 focus:ring-brand-medium"
                                :class="posicion === indiceResaltado ? 'bg-neutral-secondary-medium text-heading' : 'text-body'">
                            <span class="truncate" x-text="ambiente.nombre"></span>
                            <svg class="w-4 h-4 shrink-0 text-fg-brand" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m7-7H5"/></svg>
                        </button>

                    </li>
                </template>

                <li x-show="ambientesVisibles().length === 0 && ! puedeAgregarAmbiente()" class="px-3 py-2.5 text-sm text-body">
                    No hay ambientes que coincidan con la busqueda.
                </li>

                {{-- Lo buscado no esta en la lista: se ofrece agregarlo. --}}
                <li x-show="puedeAgregarAmbiente()">
                    <button type="button" @click="abrirNuevoAmbiente()"
                            class="flex w-full items-center gap-2 px-3 py-2.5 text-start text-sm font-medium text-fg-brand hover:bg-neutral-secondary-medium focus:outline-none focus:ring-2 focus:ring-brand-medium">
                        <svg class="w-4 h-4 shrink-0" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m7-7H5"/></svg>
                        <span class="truncate">Agregar <span class="font-semibold" x-text="busquedaAmbiente.trim()"></span> como nuevo ambiente</span>
                    </button>
                </li>
            </ul>

            <p x-show="errorAmbiente !== '' && ! nuevoAmbienteAbierto" x-text="errorAmbiente" class="mt-1 text-sm text-fg-danger-strong"></p>

            {{-- Alta de un ambiente que no esta en la lista. --}}
            <div x-show="nuevoAmbienteAbierto" x-cloak class="mt-2 rounded-base border border-default bg-neutral-secondary-soft p-3">
                <p class="text-sm font-medium text-heading">Nuevo ambiente</p>
                <div class="mt-2 flex flex-col gap-2 sm:flex-row">
                    <select id="{{ $idPrefijo }}_nuevo_ambiente_tipo" x-model="nuevoAmbienteTipo"
                            aria-label="Tipo de ambiente"
                            class="block w-full sm:w-40 px-3 py-2.5 border text-sm rounded-base shadow-xs bg-neutral-secondary-medium border-default-medium text-heading focus:ring-brand focus:border-brand">
                        <template x-for="(etiqueta, clave) in tiposAmbiente" :key="clave">
                            <option :value="clave" x-text="etiqueta" :selected="clave === nuevoAmbienteTipo"></option>
                        </template>
                    </select>
                    <input type="text" id="{{ $idPrefijo }}_nuevo_ambiente_nombre" x-model="nuevoAmbienteNombre"
                           @keydown.enter.prevent="guardarAmbiente()" @keydown.escape="cerrarNuevoAmbiente()"
                           maxlength="40" autocomplete="off" placeholder="Numero o nombre, ej. 625"
                           aria-label="Numero o nombre del ambiente"
                           class="block w-full min-w-0 flex-1 p-2.5 border border-default-medium bg-neutral-secondary-medium text-heading text-sm rounded-base focus:ring-brand focus:border-brand shadow-xs placeholder:text-body" />
                </div>
                <p class="mt-2 text-xs text-body" x-show="nombreNuevoAmbiente() !== '' && ! nuevoAmbienteRepetido()">
                    Se guardara como: <span class="font-semibold text-heading" x-text="nombreNuevoAmbiente()"></span>
                </p>
                {{-- Ya registrado (aunque escrito distinto): no se crea otro,
                     se ofrece elegir el que existe. --}}
                <div x-show="nuevoAmbienteRepetido()" class="mt-2 flex flex-wrap items-center gap-2 text-sm">
                    <span class="text-fg-danger-strong">
                        Ese ambiente ya existe: <span class="font-semibold" x-text="nuevoAmbienteRepetido()?.nombre"></span>
                    </span>
                    <button type="button" @click="elegirRepetido()"
                            class="rounded-base border border-default px-2 py-1 text-xs font-medium text-fg-brand hover:bg-neutral-secondary-medium">
                        Elegir este
                    </button>
                </div>
                <p x-show="errorAmbiente !== ''" x-text="errorAmbiente" class="mt-2 text-sm text-fg-danger-strong"></p>
                <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:justify-end">
                    <button type="button" @click="cerrarNuevoAmbiente()"
                            class="inline-flex items-center justify-center rounded-base border border-default px-4 py-2 text-sm font-medium text-body hover:bg-neutral-secondary-medium">
                        Cancelar
                    </button>
                    <button type="button" @click="guardarAmbiente()" :disabled="guardandoAmbiente || nombreNuevoAmbiente() === '' || nuevoAmbienteRepetido() !== null"
                            class="inline-flex items-center justify-center rounded-base bg-brand px-4 py-2 text-sm font-medium text-white hover:bg-brand-strong disabled:cursor-not-allowed disabled:opacity-50">
                        <span x-text="guardandoAmbiente ? 'Agregando...' : 'Agregar ambiente'"></span>
                    </button>
                </div>
            </div>

            {{-- Elegidos: cada uno con su papelera para sacarlo. --}}
            <ul class="mt-3 flex flex-col gap-2">
                <template x-for="ambiente in ambientesElegidos" :key="ambiente.id">
                    <li class="flex items-center justify-between gap-2 px-3 py-2 rounded-base border border-default bg-neutral-secondary-soft">
                        <span class="truncate text-sm text-heading" x-text="ambiente.nombre"></span>
                        <button type="button" @click="quitarAmbiente(ambiente.id)"
                                class="shrink-0 inline-flex items-center justify-center w-9 h-9 rounded-base text-body hover:text-fg-danger hover:bg-neutral-secondary-medium focus:outline-none focus:ring-2 focus:ring-danger-medium"
                                :aria-label="'Quitar ' + ambiente.nombre" title="Quitar ambiente">
                            <svg class="w-4 h-4" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0 1 16.138 21H7.862a2 2 0 0 1-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 0 0-1-1H10a1 1 0 0 0-1 1v3M4 7h16"/></svg>
                            <span class="sr-only" x-text="'Quitar ' + ambiente.nombre"></span>
                        </button>
                    </li>
                </template>
            </ul>

            {{-- Los ambientes elegidos viajan al servidor como campos
                 ocultos: la lista es de Alpine y no tiene inputs. --}}
            <template x-for="ambiente in ambientesElegidos" :key="'envio_' + ambiente.id">
                <input type="hidden" name="ambientes[]" :value="ambiente.id" />
            </template>

            <p x-show="errorDe('ambientes')" x-text="errorDe('ambientes')"
               class="mt-1 text-sm text-fg-danger-strong"></p>
        </div>

        <div>
            <p class="block mb-2.5 text-sm font-medium text-heading" id="{{ $idPrefijo }}_materiales_examen">
                Material permitido
            </p>

            <ul class="flex flex-col gap-3"
                aria-labelledby="{{ $idPrefijo }}_materiales_examen">
                @forelse ($materiales as $material)
                    <li>
                        <x-ui.checkbox
                            id="{{ $idPrefijo }}_material_{{ $material['id'] }}"
                            name="materiales[]"
                            label="{{ $material['descripcion'] }}"
                            value="{{ $material['id'] }}"
                            x-model="materialesElegidos"
                            :checked="in_array((int) $material['id'], $materialesElegidos, true)"
                        />
                    </li>
                @empty
                    <li class="text-sm text-body">Todavia no hay materiales cargados en el catalogo.</li>
                @endforelse
            </ul>

            <p x-show="errorDe('materiales')" x-text="errorDe('materiales')"
               class="mt-1 text-sm text-fg-danger-strong"></p>
        </div>

        {{-- Materiales que no estan en el catalogo: texto libre, igual que las
             normas personalizadas (un material por renglon). El maxlength del
             textarea es lo que corta a 300. --}}
        <x-ui.textarea
            label="Materiales personalizados"
            id="{{ $idPrefijo }}_materiales_personalizados_examen"
            name="materiales_personalizados"
            rows="3"
            maxlength="300"
            placeholder="Ingrese materiales personalizados para el examen"
            x-model="materialesPersonalizados"
            x-bind:class="claseErrorDe('materiales_personalizados')"
            x-bind:aria-invalid="errorDe('materiales_personalizados') ? 'true' : null"
        />
        <p x-show="errorDe('materiales_personalizados')" x-text="errorDe('materiales_personalizados')"
           class="mt-1 text-sm text-fg-danger-strong"></p>

     
        <div>
            <p class="block mb-2.5 text-sm font-medium text-heading" id="{{ $idPrefijo }}_normas_examen">
                Normas
            </p>

            <ul class="flex flex-col gap-3"
                aria-labelledby="{{ $idPrefijo }}_normas_examen">
                @forelse ($normas as $norma)
                    <li>
                        <x-ui.checkbox
                            id="{{ $idPrefijo }}_norma_{{ $norma['id'] }}"
                            name="normas[]"
                            label="{{ $norma['detalle'] }}"
                            value="{{ $norma['id'] }}"
                            x-model="normasElegidas"
                            :checked="in_array((int) $norma['id'], $normasElegidas, true)"
                        />
                    </li>
                @empty
                    <li class="text-sm text-body">Todavia no hay normas cargadas en el catalogo.</li>
                @endforelse
            </ul>

            <p x-show="errorDe('normas')" x-text="errorDe('normas')"
               class="mt-1 text-sm text-fg-danger-strong"></p>
        </div>

        {{-- Normas propias del examen. El maxlength del textarea es lo
             que corta a 300. --}}
        <x-ui.textarea
            label="Normas personalizadas"
            id="{{ $idPrefijo }}_normas_personalizadas_examen"
            name="normas_personalizadas"
            rows="3"
            maxlength="300"
            placeholder="Ingrese normas personalizadas para el examen"
            x-model="normasPersonalizadas"
            x-bind:class="claseErrorDe('normas_personalizadas')"
            x-bind:aria-invalid="errorDe('normas_personalizadas') ? 'true' : null"
        />
        <p x-show="errorDe('normas_personalizadas')" x-text="errorDe('normas_personalizadas')"
           class="mt-1 text-sm text-fg-danger-strong"></p>
    </div>
    <div x-show="todosLosErrores().length > 0" x-cloak>
        <x-ui.alert type="danger" title="{{ $esEdicion ? 'No se pudo guardar' : 'Revisa los datos del examen' }}">
            <span x-text="todosLosErrores().join(' ')"></span>
        </x-ui.alert>
    </div>
    @if ($esEdicion)
        {{-- Resultado del guardado (Task #261): exito o un error que no sea de
             un campo (por ejemplo, de red). Los errores por campo los muestra
             cada campo con errorDe(). --}}
        <div x-show="exito" x-cloak>
            <x-ui.alert type="success" title="Examen actualizado">Examen actualizado con exito.</x-ui.alert>
        </div>
    @endif

    {{-- Aviso de fecha repetida: sirve al crear y al editar. El formulario ya
         verifico la fecha con el listado del docente. El boton principal
         reenvia/guarda aceptando; "Cancelar" deja el formulario tal cual. --}}
    <div
            x-show="avisoMismoDia"
            x-cloak
            tabindex="-1"
            role="dialog"
            aria-modal="true"
            aria-labelledby="{{ $idPrefijo }}_titulo_aviso_mismo_dia"
            @click.self="avisoMismoDia = false"
            @keydown.escape.window="avisoMismoDia = false"
            class="overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 flex justify-center items-center w-full md:inset-0 h-full max-h-full bg-overlay-modal/50"
        >
            <div class="relative p-4 w-full max-w-md max-h-full">
                <div class="relative bg-neutral-primary-soft border border-default rounded-base shadow-sm p-4 md:p-6">
                    <div class="flex items-center justify-between border-b border-default pb-4 md:pb-5">
                        <h3 id="{{ $idPrefijo }}_titulo_aviso_mismo_dia" class="text-lg font-medium text-heading">
                            Examen ya programado
                        </h3>
                        <button type="button" @click="avisoMismoDia = false"
                            class="text-body bg-transparent hover:bg-neutral-tertiary hover:text-heading rounded-base text-sm w-9 h-9 ms-auto inline-flex justify-center items-center cursor-pointer">
                            <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 18 6M6 6l12 12"/></svg>
                            <span class="sr-only">Cerrar aviso</span>
                        </button>
                    </div>

                    <div class="py-4">
                        <p class="text-sm text-body" x-text="mensajeMismoDia"></p>
                    </div>

                    <div class="flex flex-col gap-3 border-t border-default pt-4 sm:flex-row">
                        <x-ui.button type="button" variant="default" class="w-full justify-center sm:w-auto"
                            x-on:click="{{ $esEdicion ? 'confirmarEdicion()' : 'enviarCreacion()' }}">
                            {{ $esEdicion ? 'Guardar cambios' : 'Crear' }}
                        </x-ui.button>
                        <x-ui.button-cancelar class="w-full justify-center sm:w-auto"
                            @click="avisoMismoDia = false">
                            Cancelar
                        </x-ui.button-cancelar>
                    </div>
                </div>
            </div>
        </div>

    {{-- En mobile la barra de botones queda fija abajo al bajar por el
         formulario (es largo), asi "Guardar examen" siempre esta a la vista. --}}
    <div class="border-t border-default pt-4 flex flex-col-reverse gap-[2vh] sm:flex-row max-lg:sticky max-lg:bottom-0 max-lg:z-10 max-lg:-mx-4 max-lg:-mb-4 max-lg:bg-neutral-primary-soft max-lg:px-4 max-lg:pb-4">
        {{-- {{ }} y no la directiva js: dentro del atributo de un componente
             Blade las directivas no se compilan y llegaban tal cual al
             navegador, así que el clic fallaba y no volvía. --}}
        <x-ui.button-cancelar class="flex-1" @click="window.location.href = {{ \Illuminate\Support\Js::from($urlCancelar) }}">Cancelar</x-ui.button-cancelar>
        {{-- Los atributos de un componente Blade no admiten @if (el @endif
             quedaba suelto y rompía la página): lo de edición va con ternarios.
             Al crear, el clic no hace nada extra y el botón envía el form. --}}
        <x-ui.button type="{{ $esEdicion ? 'button' : 'submit' }}" variant="default" class="flex-1"
            x-on:click="{{ $esEdicion ? 'guardar()' : '' }}"
            x-bind:disabled="{{ $esEdicion ? 'guardando || confirmando' : 'confirmando' }}">
            @if ($esEdicion)
                <span x-text="guardando ? 'Guardando...' : 'Guardar cambios'"></span>
            @else
                Guardar examen
            @endif
        </x-ui.button>
    </div>
    </form>

    <script type="application/json" id="{{ $idIndiceAmbientes }}">@json($ambientes)</script>
</div>

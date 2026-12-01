{{--
    @file    monitor-en-vivo.blade.php
    @author  David E. Chavez T. <virzuzz12345@gmail.com>
    @created 2026-09-29
    @updated 2026-10-12
    @updated 2026-11-07
    @updated 2026-11-29

    @description
    Vista del monitor en vivo: tarjetas de conteo, tabla de estudiantes del
    examen en curso y los cinco modales del control de ingreso. Cada fila pinta
    el estado real (Ingresó / Rechazado / Sospechoso / C. de Riesgos / Pendiente)
    y su botón abre el modal que corresponde al estado, con los datos reales del
    examen (materia, aula, material permitido) y del registro o de la incidencia.

    El botón despacha el evento del modal por el payload; los modales emiten los
    eventos de acción (`confirmar-ingreso`, `rechazar-ingreso`, `permitir-ingreso`,
    `registrar-tramposo`) que escucha `MonitorEnVivo`.

    Es la versión componente de la antigua `pages/monitoreo.blade.php`. El título
    se declara como sección porque el componente delega el layout con
    `->extends('layouts.app')`; el `<div>` raíz va solo, sin `@section('content')`,
    porque Livewire envuelve el cuerpo del componente en esa sección.

    @see  \App\Livewire\Monitoreo\MonitorEnVivo
    @see  resources/views/components/ui/modal-registro-ingreso.blade.php

    @changelog
    - 2026-09-24  [David E. Chavez T.]  feat: creación inicial de la vista mock.
    - 2026-10-10  [David E. Chavez T.]  feat: la vista pasa al componente Livewire
      del monitor; los estados, la materia, el aula y el material salen del
      examen real, y el botón de cada fila arma el payload del modal con esos
      datos en vez de valores fijos.
    - 2026-10-10  [T1]  feat: subtítulo en el header con la materia y el tipo de
      examen, y el título de la tabla ("Registro de ingresos"), el buscador y los
      filtros pasan a una sola fila. Antes eran dos filas separadas dentro del
      card y la materia estaba al lado del título, sin el tipo de examen.
    - 2026-10-11  [Valery D. Ortuno P]  feat: el botón antes llamado
      "Registrar ingreso" pasa a ser "Registrar incidencia". Solo cambia el
      nombre y se quita el ícono "+"; el enlace y el resto del monitor no se
      tocan.
    - 2026-10-12  [Diego Tejerina]  fix: la tabla fija un ancho mínimo
      (min-w-[640px]) para que en mobile las columnas no se aplasten; el
      scroll horizontal queda dentro de la tabla, no en la página.
    - 2026-10-12  [Diego Tejerina]  fix: la barra de "Registro de ingresos"
      (título + buscador + filtros) pasa de `flex flex-wrap` suelto a un
      apilado explícito en mobile (`flex-col`, `sm:flex-row` desde ahí). Con
      flex-wrap solo, el min-w-[220px] del buscador no contaba para la
      decisión de ajustar a una línea (esa usa el tamaño natural del
      contenido) y el botón "Tramposos" terminaba empujado fuera de la
      pantalla en vez de bajar de línea.
    - 2026-10-12  [Diego Tejerina]  feat: en mobile (`lg:hidden`) las 6 cards
      apiladas (estado + 5 métricas) se reemplazan por una sola card
      compacta: el estado arriba (punto + "En curso" + horario) y una grilla
      de 3 columnas con las mismas 5 métricas debajo. Desde `lg:` sigue
      siendo la fila de 6 cards de siempre, sin cambios.
    - 2026-10-12  [Diego Tejerina]  fix: las 6 cards pasan a x-ui.stat-card
      (mismo componente y mismo grid de 2/6 columnas que /materias/{curso}):
      el recuadro del ícono no tenía `shrink-0`, así que con texto largo
      ("Deshabilitados", o el horario de "En curso") se aplastaba en vez de
      quedarse cuadrado. Se quita la card compacta de mobile, ya no hace
      falta. El `@section('header')` hecho a mano se reemplaza por
      @section('subtitle') + @section('header-actions') (con "Registrar
      incidencia" ahí, azul relleno): esta vista se había quedado con el
      header viejo cuando se armó x-ui.page-header, y por eso no tenía
      hamburguesa en mobile. La tabla pasa a `compact` (misma altura de fila
      que la de /materias/{curso}) y la búsqueda deja el botón "Buscar" por
      `wire:model.live.debounce.350ms` con reseteo de página en cada tecla.
    - 2026-10-12  [T1]  refactor: el botón "Registrar incidencia" abre directo
      el formulario (antes pasaba por la pantalla intermedia "Registro ingreso")
      y le manda el examen en curso, el rol de docente y el usuario por la URL.
    - 2026-10-25  [Valery D. Ortuno P]  feat: se quita el botón oculto que
      llevaba a la página de registro (retirada); "Reportar SIS" pasa a
      "Registrar incidencia" y abre el modal del estudiante no inscrito, y se
      suman el modal de confirmación del registro y el estado (Confirmado o En
      revision) según el rol en los modales (HU 5).
    - 2026-11-07  [Valery D. Ortuno P]  fix: una incidencia puede tener varios
      motivos; el badge «Incidencia» sale si alguno de ellos es de ingreso.
    - 2026-11-29  [Valery D. Ortuno P]  style: en mobile (debajo de `lg`)
      el titulo con el buscador y los filtros se queda fijo debajo del
      header al bajar (`barra-fija`). Los filtros van en una fila con scroll
      de lado (como en Ver examenes) en vez de bajar a otra linea.
    - 2026-11-29  [Valery D. Ortuno P]  fix: Ingreso ya no muestra el boton
      "Atras" a "Proximos Examenes", que sale del sistema.
--}}

@section('title', $modoVista === 'monitor' ? 'Monitor en vivo' : 'Registro de ingresos')

@php
    use Illuminate\View\ComponentAttributeBag;
    use Illuminate\View\ComponentSlot;

    if ($this->idExamen > 0) {
        $examen = $this->examen;
    $finExamen = \Carbon\Carbon::parse($examen->hora_inicio)->addMinutes((int) $examen->duracion)->format('H:i');
    $materia = $examen->cursos->sortBy('id_curso')->first()?->nombre_curso ?? '—';
    $materialPermitido = $examen->materialesPermitidos->pluck('descripcion')->implode(', ');

    $tipoExamen = \App\Enums\TipoExamen::etiquetaDe(
        $examen->tipoExamen?->nombre_tipo_examen,
        $examen->nombre_examen,
    );
    $fechaExamen = $examen->fecha !== null
        ? \Carbon\Carbon::parse($examen->fecha)->format('d/m/Y')
        : null;
    $fechaHoraExamen = collect([
        $fechaExamen,
        substr((string) $examen->hora_inicio, 0, 5),
    ])->filter()->implode(' ');
    $descripcionExamen = collect([$tipoExamen, $fechaHoraExamen])
        ->filter()
        ->implode(' · ');

    $subtituloExamen = collect([
        $tipoExamen,
        $materia,
        $fechaHoraExamen,
    ])->filter()->implode(' · ');

    $formatearAulas = static function (?string $aulas): string {
        $lista = collect(explode(',', (string) $aulas))
            ->map(fn (string $aula): string => trim($aula))
            ->filter()
            ->values();

        return $lista->isEmpty() ? 'Sin aula' : $lista->implode(' o ');
    };

    // Insignia de estado: se rinde con el componente del design system para no
    // duplicar el mapa de colores de `x-ui.badge`. `ComponentSlot` implementa
    // `Htmlable`, así que el texto se escapa antes de construirlo.
    $badgeGenerico = function (string $tipo, string $texto): string {
        $clases = match ($tipo) {
            'status-habilitado' => 'inline-flex items-center px-2 py-1 text-xs font-medium rounded-full border border-green-200 bg-green-100 text-green-800',
            'ingreso' => 'inline-flex items-center px-2 py-1 text-xs font-medium rounded-full border border-blue-200 bg-blue-100 text-blue-800',
            'status-no-habilitado', 'rechazado', 'riesgo' => 'inline-flex items-center px-2 py-1 text-xs font-medium rounded-full border border-red-200 bg-red-100 text-red-800',
            'status-pendiente' => 'inline-flex items-center px-2 py-1 text-xs font-medium rounded-full border border-gray-200 bg-gray-100 text-gray-800',
            'status-en-revision' => 'inline-flex items-center px-2 py-1 text-xs font-medium rounded-full border border-yellow-200 bg-yellow-100 text-yellow-800',
            'status-central-riesgos' => 'inline-flex items-center px-2 py-1 text-xs font-medium rounded-full border border-red-200 bg-red-100 text-red-800',
            default => 'inline-flex items-center px-2 py-1 text-xs font-medium rounded-full border border-blue-200 bg-blue-100 text-blue-800',
        };

        return '<span class="'.$clases.'">'.e($texto).'</span>';
    };

    $badgeHabilitacion = fn (bool $habilitado): string => $badgeGenerico(
        $habilitado ? 'status-habilitado' : 'status-no-habilitado',
        $habilitado ? 'Habilitado' : 'Deshabilitado',
    );

    $badgeIngreso = function (array $estudiante, ?array $incidencia) use ($badgeGenerico): string {
        $estadoAsistencia = $estudiante['estado_asistencia'] ?? 'pendiente';

        if ($estadoAsistencia === 'presente') {
                        return $badgeGenerico('ingreso', 'Ingresó');
        }

        if ($estadoAsistencia === 'rechazado') {
            return $badgeGenerico('status-no-habilitado', 'Rechazado');
        }

        if ($estadoAsistencia === 'riesgo') {
            return $badgeGenerico('status-en-revision', 'Sospechoso');
        }

        return $badgeGenerico('status-pendiente', 'Pendiente');
    };

    $badgeIncidencia = function (?array $incidencia) use ($badgeGenerico, $examen): string {
        if ($incidencia === null) {
            return '';
        }

        $motivosIngreso = array_map(
            fn ($m) => $m->value,
            \App\Enums\Motivo::paraIngreso()
        );

        // Incidencia preexistente de otro examen -> C. de Riesgos (rojo).
        if (($incidencia['examen_id'] ?? null) !== (int) $examen->id_examen) {
            return $badgeGenerico('status-central-riesgos', 'C. de Riesgos');
        }

        // Incidencia registrada durante el ingreso -> Incidencia (amarillo):
        // alguno de sus motivos es de ingreso.
        if (array_intersect($incidencia['motivos'] ?? [], $motivosIngreso) !== []) {
            return $badgeGenerico('status-en-revision', 'Incidencia');
        }

        // Incidencia registrada durante el monitor -> C. de Riesgos (rojo) si tramposo.
        if (($incidencia['tipo'] ?? null) === \App\Enums\TipoInfraccion::Tramposo->value) {
            return $badgeGenerico('status-central-riesgos', 'C. de Riesgos');
        }

        return $badgeGenerico('status-en-revision', 'Incidencia');
    };

    // Botón de la fila: es el `x-ui.button` del sistema (mismo juego de clases)
    // pero armado como HTML porque la fila viaja dentro de `x-ui.table`. El
    // payload va como JSON escapado para que quepa en el atributo y Alpine lo
    // reciba ya decodificado.
    $clasesBoton = 'inline-flex items-center justify-center box-border border border-transparent focus:ring-4 focus:ring-brand-medium shadow-xs font-medium leading-5 rounded-base focus:outline-none text-white bg-brand hover:bg-brand-strong px-3 py-1.5 text-xs';

    $boton = function (array $datos, string $evento, string $etiqueta) use ($clasesBoton): string {
        return sprintf(
            '<button type="button" class="%s" @click="$dispatch(\'%s\', %s)">%s</button>',
            $clasesBoton,
            e($evento),
            e(json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)),
            e($etiqueta),
        );
    };

    $filas = [];
    $tarjetas = [];
    $filasIngresados = [];
    $filasPendientes = [];
    $tarjetasIngresados = [];
    $tarjetasPendientes = [];

    foreach ($this->estudiantes as $estudiante) {
        $incidencia = $estudiante['incidencia'] ?? null;

        // Estado visual y botón que abre el modal según lo que la fila tenga:
        // ingresó -> M2, rechazado -> M3, tramposo -> M4, resto -> M1.
        $estadoVisual = match (true) {
            $incidencia !== null => 'central',
            $estudiante['estado_asistencia'] === 'presente' => 'ingreso',
            $estudiante['estado_asistencia'] === 'rechazado' => 'rechazado',
            default => 'pendiente',
        };

        [$evento, $etiqueta] = match ($estadoVisual) {
                        'ingreso' => ['abrir-modal-ingresado', 'Reporte'],
            'rechazado' => ['abrir-modal-no-habilitado', 'Ingreso'],
            'central' => ['abrir-modal-central-riesgos', 'Reporte'],
            default => ['abrir-modal-ingreso', 'Ingreso'],
        };

        $nombreCompleto = trim($estudiante['nombre'].' '.$estudiante['apellido']);
        $horaIngreso = $estudiante['hora_ingreso'] ? substr($estudiante['hora_ingreso'], 0, 5) : '—';
        $horaModal = $estudiante['hora_ingreso']
            ? substr($estudiante['hora_ingreso'], 0, 8)
            : substr((string) $examen->hora_inicio, 0, 8);

        $aulaAsignada = $formatearAulas($estudiante['aula'] ?? null);

        $datos = [
            'nombre' => $nombreCompleto,
            'sis' => $estudiante['sis'],
            'materia' => $materia,
            'examen' => $descripcionExamen,
            'aula' => $aulaAsignada,
            'aulaActual' => $aulaAsignada,
            'aulaRegistrada' => $estudiante['aula_registro'] ?? '—',
            'ambientes' => $examen->ambientes->map(fn ($ambiente) => ['id' => $ambiente->id_ambiente, 'nombre' => $ambiente->nombre_ambiente])->values()->all(),
            'habilitacion' => $estadoVisual === 'rechazado' ? 'No habilitado' : 'Habilitada',
            'horaRegistro' => $horaModal,
            'materialPermitido' => $materialPermitido,
            'registrador' => $estudiante['registrador'] ?? '—',
            'registrado' => $incidencia['fecha'] ?? '',
            'materiaOrigen' => $materia,
            'estadoOrigen' => $incidencia['estado'] ?? '',
            'motivoRegistrado' => $incidencia['motivo_etiqueta'] ?? '',
        ];

        $badgesHtml = $badgeHabilitacion((bool) ($estudiante['habilitado'] ?? true))
            .' '.$badgeIngreso($estudiante, $incidencia)
            .($incidencia !== null ? ' '.$badgeIncidencia($incidencia) : '');

        $fila = [
            ['heading' => true, 'value' => $nombreCompleto],
            $estudiante['sis'],
        ];

        if ($this->modoVista === 'monitor') {
            $fila[] = $horaIngreso;
            $fila[] = $estudiante['registrador'] ?? '—';
        }

        $fila[] = ['html' => $badgesHtml];
        if ($this->modoVista === 'monitor' && $estadoVisual === 'pendiente') {
            $fila[] = '-';
        } else {
            $fila[] = ['html' => $boton($datos, $evento, $etiqueta)];
        }

                if ($estadoVisual === 'ingreso') {
            $filasIngresados[] = $fila;
            $tarjetasIngresados[] = [
                'nombre' => $nombreCompleto,
                'sis' => $estudiante['sis'],
                'hora' => $horaIngreso,
                'registrador' => $estudiante['registrador'] ?? '—',
                'estadoHtml' => $badgesHtml,
                'botonHtml' => $boton($datos, $evento, $etiqueta),
            ];
        } else {
            $filasPendientes[] = $fila;
            $tarjetasPendientes[] = [
                'nombre' => $nombreCompleto,
                'sis' => $estudiante['sis'],
                'hora' => $horaIngreso,
                'registrador' => $estudiante['registrador'] ?? '—',
                'estadoHtml' => $badgesHtml,
                'botonHtml' => ($this->modoVista === 'monitor' && $estadoVisual === 'pendiente') ? '-' : $boton($datos, $evento, $etiqueta),
            ];
        }
    }

    if ($this->modoVista === 'monitor') {
        // En monitor: ingresados primero, el resto (incidencias + pendientes) después.
        $filas = $filasIngresados;
        $tarjetas = $tarjetasIngresados;
        if ($filasIngresados !== [] && $filasPendientes !== []) {
            $filas[] = ['__separator' => true];
            $tarjetas[] = ['__separador' => true];
        }
        $filas = array_merge($filas, $filasPendientes);
        $tarjetas = array_merge($tarjetas, $tarjetasPendientes);
    } else {
        // En ingreso: pendientes primero, luego ingresados (como antes).
        $filas = $filasPendientes;
        $tarjetas = $tarjetasPendientes;
        if ($filasPendientes !== [] && $filasIngresados !== []) {
            $filas[] = ['__separator' => true];
            $tarjetas[] = ['__separador' => true];
        }
        $filas = array_merge($filas, $filasIngresados);
        $tarjetas = array_merge($tarjetas, $tarjetasIngresados);
    }
@endphp

@section('subtitle', $subtituloExamen ?? null)

{{-- El título y el subtítulo los pinta x-ui.page-header (layouts/app.blade.php),
     igual que materia-estudiantes.blade.php: esta vista tenía su propio
     @section('header') hecho a mano desde antes de que existiera ese
     componente compartido, y por eso se quedó sin la hamburguesa cuando se
     agregó ahí (el `@hasSection('header')` del layout hacía que esta vista
     nunca pasara por x-ui.page-header). --}}
<div class="flex flex-col gap-6 px-[2vh] mt-[2vh]">
    <p class="text-sm text-muted">El ingreso y el monitor se abren 15 min antes del inicio.</p>
    {{-- Los dos avisos se autodescartan a los 4s: antes se quedaban en
         pantalla para siempre hasta la próxima acción. `limpiarMensajes()`
         siempre vacía los dos mensajes ANTES de fijar uno nuevo (ver
         ejecutarAccion()), así que cada aviso nuevo pasa por "oculto" antes
         de "visible" y el `x-init` de abajo arranca de cero en cada uno,
         sin necesidad de un wire:key especial. --}}
    @if ($mensajeExito !== '')
        <div x-data x-init="setTimeout(() => $wire.limpiarMensajes(), 4000)">
            <x-ui.alert type="success" title="Listo">{{ $mensajeExito }}</x-ui.alert>
        </div>
    @endif

    @if ($mensajeError !== '')
        <div x-data x-init="setTimeout(() => $wire.limpiarMensajes(), 4000)">
            <x-ui.alert type="danger" title="No se pudo completar">{{ $mensajeError }}</x-ui.alert>
        </div>
    @endif

    @if ($this->idExamen > 0 && in_array($this->estadoAcceso(), ['registro_abierto', 'en_curso']))
    <div class="bg-neutral-primary-soft border border-default rounded-base shadow-xs p-6">
        {{-- Una sola fila: título de la tabla, buscador y filtros, en ese
             orden. El buscador crece para ocupar el hueco (`flex-1`) y
             `flex-wrap` hace que en pantallas chicas se apilen sin romperse.
             Filtro y búsqueda viajan al servidor (MonitorEnVivo::filtrar()/
             buscar()) y se aplican antes de paginar; antes se hacían acá con
             un script que ocultaba filas ya pintadas, por eso la página
             traía los 50 inscritos de una sola vez. --}}
        <div class="barra-fija flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center sm:gap-x-4 sm:gap-y-3 max-lg:-mx-6 max-lg:-mt-6 max-lg:-mb-3 max-lg:rounded-t-base max-lg:bg-neutral-primary-soft max-lg:px-6 max-lg:pt-6 max-lg:pb-3">
            <h2 class="text-lg font-semibold text-heading sm:shrink-0">{{ $modoVista === 'monitor' ? 'Monitor en vivo' : 'Registro de ingresos' }}</h2>

            <div class="flex-1 min-w-0 sm:min-w-[280px] relative">
                {{-- Sin botón "Buscar": filtra solo con lo que se escribe
                     (debounce de 350ms). wireSubmit se mantiene nada más
                     para que Enter no dispare el submit nativo del <form>
                     (recargar la página) — busqueda ya viaja sola por
                     wire:model.live. Solo letras (con tildes/ñ), dígitos y
                     espacios, igual que los demás buscadores del sistema. --}}
                <x-ui.search-input
                    name="monitor-busqueda"
                    id="monitor-busqueda"
                    placeholder="Buscar por nombre o código SIS..."
                    :show-button="false"
                    wire:model.live.debounce.350ms="busqueda"
                    wireSubmit="buscar"
                    @input="$event.target.value = $event.target.value.replace(/[^A-Za-zÁÉÍÓÚÜÑáéíóúüñ0-9 '’\-]/g, '')"
                />
                @if ($busqueda !== '')
                    <button type="button" wire:click="limpiarBusqueda"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-body hover:text-heading"
                            aria-label="Limpiar búsqueda">
                        ✕
                    </button>
                @endif
            </div>

            <div class="flex min-w-0 max-w-full gap-2 overflow-x-auto *:shrink-0 *:whitespace-nowrap">
                @if ($modoVista === 'ingreso')
                    <x-ui.button :variant="$filtro === 'todos' ? 'default' : 'secondary'" wire:click="filtrar('todos')">Todos</x-ui.button>
                    <x-ui.button :variant="$filtro === 'habilitados' ? 'default' : 'secondary'" wire:click="filtrar('habilitados')">Habilitados</x-ui.button>
                    <x-ui.button :variant="$filtro === 'deshabilitados' ? 'default' : 'secondary'" wire:click="filtrar('deshabilitados')">Deshabilitados</x-ui.button>
                @else
                    <x-ui.button :variant="$filtro === 'todos' ? 'default' : 'secondary'" wire:click="filtrar('todos')">Todos</x-ui.button>
                    <x-ui.button :variant="$filtro === 'pendientes' ? 'default' : 'secondary'" wire:click="filtrar('pendientes')">Pendientes</x-ui.button>
                    <x-ui.button :variant="$filtro === 'central-riesgos' ? 'default' : 'secondary'" wire:click="filtrar('central-riesgos')">Central de riesgos</x-ui.button>
                @endif
            </div>
        </div>

        <div class="mt-4">
            @if ($this->estudiantes->total() === 0)
                @if ($modoVista === 'ingreso' && trim($busqueda) === '')
                    <p class="text-center text-sm text-body py-6">Busque un estudiante para ver resultados.</p>
                @else
                    <p class="text-center text-sm text-body py-6">No se encontró ninguna coincidencia.</p>
                @endif
                {{-- Un estudiante que no está en la lista (no inscrito o no
                     registrado en la base) también se puede registrar: abre el
                     modal del no inscrito con el SIS buscado precargado. --}}
                <div class="text-center pb-6">
                    <x-ui.button wire:click="abrirRegistroNoInscrito" variant="danger">Registrar incidencia</x-ui.button>
                </div>
            @else
                {{-- Mobile: una tarjeta por estudiante con scroll vertical
                     normal, igual que la lista de estudiantes del curso.
                     Desde lg: vuelve a ser la tabla. --}}
                <div class="space-y-3 lg:hidden">
                    @foreach ($tarjetas as $tarjeta)
                        @if (isset($tarjeta['__separador']))
                            <hr class="border-default my-2">
                            @continue
                        @endif
                        <div class="bg-neutral-primary-soft border border-default rounded-base shadow-xs p-4">
                            <div class="min-w-0">
                                <p class="font-semibold text-heading break-words whitespace-normal">{{ $tarjeta['nombre'] }}</p>
                                <p class="text-sm text-muted break-words">{{ $tarjeta['sis'] }}</p>
                                <div class="mt-2 flex flex-wrap gap-2">
                                    {!! $tarjeta['estadoHtml'] !!}
                                </div>
                            </div>

                            @if ($modoVista === 'monitor')
                                <p class="mt-2 text-xs text-muted">Hora {{ $tarjeta['hora'] }} · Registró {{ $tarjeta['registrador'] }}</p>
                            @endif

                            <div class="mt-3 border-t border-default pt-3 text-end">
                                {!! $tarjeta['botonHtml'] !!}
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="hidden lg:block">
                    <x-ui.table
                        compact
                        min-width="min-w-[640px]"
                        :headers="$this->modoVista === 'monitor'
                            ? ['Estudiante', 'Código SIS', 'Hora', 'Registro', 'Estados', 'Acción']
                            : ['Estudiante', 'Código SIS', 'Estados', 'Acción']"
                        :rows="$filas"
                    />
                </div>
            @endif
        </div>

        {{-- Mobile: apilado (texto arriba, paginación abajo, ambos
             centrados). Desde sm: layout de escritorio (texto a la izquierda
             en absolute, paginación centrada en la misma fila). Mismo patrón
             que la lista de estudiantes del curso. Con 9 páginas, los
             botones (9 números + 2 flechas) no entran en el ancho de la
             card en mobile y se salían del borde redondeado hacia los dos
             lados; el `overflow-x-auto` los deja con scroll propio en vez
             de desbordar la card. --}}
        @if ($this->estudiantes->total() > 0)
            <div class="mt-6 flex flex-col items-center gap-2 sm:relative sm:flex-row sm:items-center sm:justify-center sm:gap-0 sm:min-h-[2rem]">
                <p class="text-sm text-muted text-center sm:absolute sm:left-0 sm:text-left">
                    Mostrando {{ $this->estudiantes->count() }} de {{ $this->estudiantes->total() }} estudiantes
                </p>

                @if ($this->estudiantes->lastPage() > 1)
                    <div class="max-w-full overflow-x-auto">
                        <x-ui.pagination
                            :interactive="true"
                            :active-filled="true"
                            size="sm"
                            :current="$this->estudiantes->currentPage()"
                            :total="$this->estudiantes->lastPage()"
                        />
                    </div>
                @endif
            </div>
        @endif
    </div>

    @else
        <p class="text-center text-base font-bold text-body py-6">No hay ningún examen en curso.</p>
    @endif

    <x-ui.modal-registro-ingreso />
    <x-ui.modal-estudiante-ingresado />
    <x-ui.modal-no-habilitado />
    <x-ui.modal-central-riesgos />
    <x-ui.modal-registrar-tramposo :contexto="$modoVista" :como-auxiliar="$this->registraComoAuxiliar" />
    <x-ui.modal-registrar-no-inscrito :contexto="$modoVista" :como-auxiliar="$this->registraComoAuxiliar" />
    <x-ui.modal-opciones-rechazo />

    @if ($incidenciaRegistrada)
        <x-ui.modal-incidencia-registrada />
    @endif

</div>

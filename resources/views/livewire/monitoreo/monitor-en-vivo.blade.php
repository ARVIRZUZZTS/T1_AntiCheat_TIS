{{--
    @file    monitor-en-vivo.blade.php
    @author  David E. Chavez T. <virzuzz12345@gmail.com>
    @updated 2026-11-29
    @updated 2026-12-08
    @updated 2026-12-23

    Vista del monitor y registro de ingresos con modales para sus acciones.
    Los eventos de los modales son atendidos por el componente MonitorEnVivo.

    @changelog
    - [David E. Chavez T.] Vista inicial e integración con Livewire.
    - [T1] Encabezado y acceso al registro de incidencias.
    - [Diego Tejerina] Búsqueda y diseño adaptable.
    - [Valery D. Ortuno P] Modales de incidencia y ajustes móviles.
    - 2026-12-08  [Valery D. Ortuno P]  feat: tiempo real. Mientras el examen
      esta abierto, cada 5 s se llama a verificarCambios(); la lista solo se
      vuelve a dibujar si hubo ingresos, incidencias o cambios de estado. Sin
      examen abierto, cada 30 s revisa si alguno ya se abrio.
    - 2026-12-08  [Valery D. Ortuno P]  fix: Ingreso ya no muestra los filtros
      Todos / Habilitados / Deshabilitados (ahi no hay lista, solo busqueda).
    - 2026-12-08  [Valery D. Ortuno P]  fix: el aula de ingreso elegida se
      recuerda al recargar la pagina (si es una de las aulas del examen). El
      selector "Aula" de la pagina deja lugar a la flecha (en mobile tapaba
      el nombre del aula) y tambien guarda el aula elegida.
    - 2026-12-08  [Valery D. Ortuno P]  style: el examen que se controla
      (tipo, materia, fecha y hora) pasa de la cabecera, donde se cortaba en
      mobile, a un titulo arriba del aviso de los 15 minutos. El aviso solo se
      muestra mientras el examen todavia no se abre.
    - 2026-12-08  [Valery D. Ortuno P]  style: en mobile la barra fija deja
      solo el buscador y los filtros (el nombre ya esta en la cabecera).
    - 2026-12-08  [Valery D. Ortuno P]  feat: el Monitor suma los filtros
      Habilitados y Deshabilitados en la misma fila.
    - 2026-12-23  [OchoaCesar]  feat: tiempo efectivo. En el titulo, el boton
      «Iniciar examen» guarda el inicio en examen.iniciado_en y lo reemplaza
      por un cronómetro (Alpine, arranca desde el instante del servidor y
      cuenta solo); el contador «Ingresados X de Y» suma los presentes sobre
      el total de inscritos. Boton y cronometro solo en la ventana del
      examen; el contador, siempre que haya examen.
--}}

@section('title', match ($modoVista) {
    'monitor' => 'Monitor en vivo',
    'reportes' => 'Reportes en vivo',
    default => 'Registro de ingresos',
})

@php
    use Illuminate\View\ComponentAttributeBag;
    use Illuminate\View\ComponentSlot;

    if ($this->idExamen > 0) {
        $examen = $this->examen;
        $conteoIngresados = $this->conteoIngresados;

        // Texto inicial del cronómetro para no pintar 00:00:00 un instante
        // antes de que Alpine arranque; después el reloj corre solo.
        $segundosEfectivos = $examen->iniciado_en !== null
            ? max(0, now()->getTimestamp() - $examen->iniciado_en->getTimestamp())
            : 0;
        $textoEfectivo = sprintf(
            '%02d:%02d:%02d',
            intdiv($segundosEfectivos, 3600),
            intdiv($segundosEfectivos % 3600, 60),
            $segundosEfectivos % 60,
        );
    $ambientesIngreso = $examen->ambientes
        ->map(fn ($ambiente) => [
            'id' => (string) $ambiente->id_ambiente,
            'nombre' => $ambiente->nombre_ambiente,
        ])
        ->values()
        ->all();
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

        // En el monitor no se permite ni rechaza ingreso: a todos (ingresados,
        // central de riesgos, pendientes y rechazados) solo se les puede
        // registrar incidencia (M2) por si se encuentra algo.
        if ($this->modoVista === 'monitor') {
            [$evento, $etiqueta] = ['abrir-modal-ingresado', 'Reporte'];
        }

        $nombreCompleto = trim($estudiante['nombre'].' '.$estudiante['apellido']);
        $horaIngreso = $estudiante['hora_ingreso'] ? substr($estudiante['hora_ingreso'], 0, 5) : '—';
        // Sin ingreso aún: el modal muestra la hora actual al abrirse.
        $horaModal = $estudiante['hora_ingreso']
            ? substr($estudiante['hora_ingreso'], 0, 8)
            : '';

        $aulaAsignada = $formatearAulas($estudiante['aula'] ?? null);

        $datos = [
            'nombre' => $nombreCompleto,
            'sis' => $estudiante['sis'],
            'materia' => $materia,
            'examen' => $descripcionExamen,
            'aula' => $aulaAsignada,
            'aulaActual' => $aulaAsignada,
            'aulaRegistrada' => $estudiante['aula_registro'] ?? '—',
            'ambientes' => $ambientesIngreso,
            'habilitacion' => $estadoVisual === 'rechazado' ? 'No habilitado' : 'Habilitada',
            'horaRegistro' => $horaModal,
            'materialPermitido' => $materialPermitido,
            'registrador' => $estudiante['registrador'] ?? '—',
            'registrado' => $incidencia['fecha'] ?? '',
            'materiaOrigen' => $materia,
            'estadoOrigen' => $incidencia['estado'] ?? '',
            'motivoRegistrado' => $incidencia['motivo_etiqueta'] ?? '',
            'evidenciaUrl' => $incidencia['evidencia_url'] ?? '',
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
        $fila[] = ['html' => $boton($datos, $evento, $etiqueta)];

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
                'botonHtml' => $boton($datos, $evento, $etiqueta),
            ];
        }
    }

    // En monitor se invierten los grupos para que los ingresados vayan primero.
    if ($this->modoVista === 'monitor') {
        $tmpFilas = $filasPendientes;
        $filasPendientes = $filasIngresados;
        $filasIngresados = $tmpFilas;
        $tmpTarjetas = $tarjetasPendientes;
        $tarjetasPendientes = $tarjetasIngresados;
        $tarjetasIngresados = $tmpTarjetas;
    }

    $filas = $filasPendientes;
    $tarjetas = $tarjetasPendientes;
    if ($filasPendientes !== [] && $filasIngresados !== []) {
        $filas[] = ['__separator' => true];
        $tarjetas[] = ['__separador' => true];
    }
    $filas = array_merge($filas, $filasIngresados);
    $tarjetas = array_merge($tarjetas, $tarjetasIngresados);
    } else {
        $examen = null;
        $ambientesIngreso = [];
        $filas = [];
        $tarjetas = [];
    }

    $aulaIngresoInicial = $ambientesIngreso[0]['id'] ?? '';
@endphp


{{-- El título y el subtítulo los pinta x-ui.page-header (layouts/app.blade.php),
     igual que materia-estudiantes.blade.php: esta vista tenía su propio
     @section('header') hecho a mano desde antes de que existiera ese
     componente compartido, y por eso se quedó sin la hamburguesa cuando se
     agregó ahí (el `@hasSection('header')` del layout hacía que esta vista
     nunca pasara por x-ui.page-header). --}}
<div
    class="flex flex-col gap-6 px-[2vh] mt-[2vh]"
    x-data
    x-init="
        const idsAulas = @js(array_map('strval', array_column($ambientesIngreso, 'id')));
        let aulaGuardada = '';
        try { aulaGuardada = localStorage.getItem('aulaIngreso') || ''; } catch (e) {}
        const aulaInicial = idsAulas.includes(aulaGuardada) ? aulaGuardada : @js((string) $aulaIngresoInicial);
        if (! $store.aulaIngreso) {
            Alpine.store('aulaIngreso', { id: aulaInicial });
        } else if (! idsAulas.includes(String($store.aulaIngreso.id))) {
            $store.aulaIngreso.id = aulaInicial;
        }
    "
>
    {{-- Examen que se esta controlando, como titulo de la pagina (antes iba
         de subtitulo en la cabecera y en mobile se cortaba). --}}
    <div class="space-y-0.5">
        @isset($tipoExamen)
            <h2 class="text-base font-semibold text-heading break-words">{{ collect([$tipoExamen, $materia])->filter()->implode(' · ') }}</h2>
            @if ($fechaHoraExamen !== '')
                <p class="text-sm text-body">{{ $fechaHoraExamen }}</p>
            @endif
        @endisset
        {{-- Tiempo efectivo (en el titulo, para ambas vistas): el docente
             inicia el examen con el boton y todos los monitores del examen
             compartido ven el mismo cronómetro, que arranca en
             examen.iniciado_en (instante absoluto: sin importar la zona
             horaria del navegador, la resta contra Date.now() da lo mismo).
             El contador suma los presentes sobre el total de inscritos; el
             poll de 5 s lo refresca cuando alguien ingresa. --}}
        @if ($this->idExamen > 0)
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 pt-1">
                @if ($examen->iniciado_en !== null)
                    <span
                        class="inline-flex items-center gap-2 text-sm font-semibold text-heading"
                        role="timer"
                        x-data="{
                            inicioMs: @js($examen->iniciado_en->getTimestamp() * 1000),
                            segundos: 0,
                            intervalo: null,
                            get texto() {
                                const s = this.segundos;
                                return String(Math.floor(s / 3600)).padStart(2, '0')
                                    + ':' + String(Math.floor((s % 3600) / 60)).padStart(2, '0')
                                    + ':' + String(s % 60).padStart(2, '0');
                            },
                            arrancar() {
                                const tick = () => {
                                    this.segundos = Math.max(0, Math.floor((Date.now() - this.inicioMs) / 1000));
                                };
                                tick();
                                clearInterval(this.intervalo);
                                this.intervalo = setInterval(tick, 1000);
                            },
                        }"
                        x-init="arrancar()"
                    >
                        <span aria-hidden="true">⏱</span>
                        <span x-text="texto">{{ $textoEfectivo }}</span>
                        <span class="font-normal text-muted">Tiempo efectivo</span>
                    </span>
                @elseif (in_array($this->estadoAcceso(), ['registro_abierto', 'en_curso'], true))
                    <x-ui.button wire:click="iniciarExamen" variant="default">Iniciar examen</x-ui.button>
                @endif

                <p class="text-sm text-body">
                    Ingresados
                    <span class="font-semibold text-heading">{{ $conteoIngresados['ingresados'] }}</span>
                    de
                    <span class="font-semibold text-heading">{{ $conteoIngresados['total'] }}</span>
                </p>
            </div>
        @endif
        {{-- Solo mientras el examen todavia no se abre. --}}
        @unless ($this->idExamen > 0 && in_array($this->estadoAcceso(), ['registro_abierto', 'en_curso']))
            <p class="text-sm text-muted">El ingreso y el monitor se abren 15 min antes del inicio.</p>
        @endunless
    </div>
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
    {{-- Tiempo real: revisa cada 5 s si hubo cambios en el examen (consulta
         liviana); solo redibuja cuando los hay. --}}
    <div wire:poll.5s="verificarCambios" class="hidden" aria-hidden="true"></div>
    @if ($modoVista !== 'reportes')
    <div class="bg-neutral-primary-soft border border-default rounded-base shadow-xs p-6">
        {{-- Una sola fila: título de la tabla, buscador y filtros, en ese
             orden. El buscador crece para ocupar el hueco (`flex-1`) y
             `flex-wrap` hace que en pantallas chicas se apilen sin romperse.
             Filtro y búsqueda viajan al servidor (MonitorEnVivo::filtrar()/
             buscar()) y se aplican antes de paginar; antes se hacían acá con
             un script que ocultaba filas ya pintadas, por eso la página
             traía los 50 inscritos de una sola vez. --}}
        <div class="barra-fija flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center sm:gap-x-4 sm:gap-y-3 max-lg:-mx-6 max-lg:-mt-6 max-lg:-mb-3 max-lg:rounded-t-base max-lg:bg-neutral-primary-soft max-lg:px-6 max-lg:pt-6 max-lg:pb-3">
            {{-- En mobile la barra es fija y la cabecera ya dice el nombre: se
                 oculta para que no se vea doble al bajar. --}}
            <h2 class="text-lg font-semibold text-heading sm:shrink-0 max-lg:hidden">{{ $modoVista === 'monitor' ? 'Monitor en vivo' : 'Registro de ingresos' }}</h2>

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

            {{-- Ingreso no muestra lista (solo resultados de busqueda), asi que
                 los filtros quedan solo en el Monitor. --}}
            @if ($modoVista === 'monitor')
                <div class="flex min-w-0 max-w-full gap-2 overflow-x-auto *:shrink-0 *:whitespace-nowrap">
                    <x-ui.button :variant="$filtro === 'todos' ? 'default' : 'secondary'" wire:click="filtrar('todos')">Todos</x-ui.button>
                    <x-ui.button :variant="$filtro === 'pendientes' ? 'default' : 'secondary'" wire:click="filtrar('pendientes')">Pendientes</x-ui.button>
                    <x-ui.button :variant="$filtro === 'habilitados' ? 'default' : 'secondary'" wire:click="filtrar('habilitados')">Habilitados</x-ui.button>
                    <x-ui.button :variant="$filtro === 'deshabilitados' ? 'default' : 'secondary'" wire:click="filtrar('deshabilitados')">Deshabilitados</x-ui.button>
                    <x-ui.button :variant="$filtro === 'central-riesgos' ? 'default' : 'secondary'" wire:click="filtrar('central-riesgos')">Central de riesgos</x-ui.button>
                </div>
            @endif

            @if ($modoVista === 'ingreso' && $ambientesIngreso !== [])
                <div class="flex items-center gap-2 sm:ms-auto">
                    <label for="monitor-aula-ingreso" class="text-sm font-medium text-heading whitespace-nowrap">Aula</label>
                    <select
                        id="monitor-aula-ingreso"
                        x-model="$store.aulaIngreso.id"
                        @change="try { localStorage.setItem('aulaIngreso', $store.aulaIngreso.id) } catch (e) {}"
                        class="block min-w-[10rem] truncate rounded-base border border-default bg-neutral-secondary-medium py-2 ps-3 pe-10 text-sm text-heading focus:border-brand focus:ring-brand"
                    >
                        @foreach ($ambientesIngreso as $ambiente)
                            <option value="{{ $ambiente['id'] }}">{{ $ambiente['nombre'] }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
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

                {{-- Monitor: si la búsqueda no encuentra a ningún estudiante que
                     ya ingresó (solo pendientes, sin acción), también se ofrece
                     registrar la incidencia como en el buscador de ingreso.
                     (En monitor los grupos se invierten: $filasPendientes son los ingresados.) --}}
                @if ($modoVista === 'monitor' && trim($busqueda) !== '' && $filasPendientes === [])
                    <div class="text-center pt-6">
                        <p class="text-sm text-body pb-3">No se encontró ningún estudiante que haya ingresado.</p>
                        <x-ui.button wire:click="abrirRegistroNoInscrito" variant="danger">Registrar incidencia</x-ui.button>
                    </div>
                @endif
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
    @endif

    @if ($modoVista === 'reportes')
        <section aria-label="Reportes en vivo">
            @if ($this->estadoAcceso() === 'en_curso' && $this->idCursoReporte !== null)
                @php
                    $parcialesReporte = [
                        'asistencia' => 'partials.reportes.asistencia',
                        'ingresos' => 'partials.reportes.ingresos-ilegales',
                        'horarios' => 'partials.reportes.horario-ingreso',
                    ];
                @endphp
                <div
                    wire:key="reportes-en-vivo-{{ $this->idExamen }}-{{ $this->idCursoReporte }}"
                    x-data="{
                        tab: @js($this->tabReporte),
                        idCurso: @js((string) $this->idCursoReporte),
                        idExamen: @js((string) $this->idExamen),
                        nombreMateria: @js($materia),
                        tipoExamen: @js($tipoExamen),
                        fechaExamen: @js($fechaExamen),

                        actualizarReportes(enVivo = false) {
                            this.$dispatch('reporte-seleccion-actualizada', {
                                idCurso: this.idCurso,
                                idExamen: this.idExamen,
                                nombreMateria: this.nombreMateria,
                                tipoExamen: this.tipoExamen,
                                fechaExamen: this.fechaExamen,
                                enVivo: enVivo,
                                tab: this.tab
                            });
                        },

                        init() {
                            this.$nextTick(() => this.actualizarReportes());
                        }
                    }"
                    x-on:monitor-reportes-actualizar.window="actualizarReportes(true)"
                    class="bg-neutral-primary-soft border border-default rounded-base shadow-xs p-6"
                >
                    <h2 class="text-lg font-semibold text-heading">Reportes en vivo</h2>

                    <section class="mt-4">
                        @include($parcialesReporte[$this->tabReporte])
                    </section>
                </div>
            @endif
        </section>
    @endif

    @else
        {{-- Sin examen abierto: cada 30 s revisa si alguno ya entro en su
             horario y, si es asi, lo muestra sin recargar la pagina. --}}
        <div wire:poll.30s="verificarApertura" class="hidden" aria-hidden="true"></div>
        <p class="text-center text-base font-bold text-body py-6">No hay ningún examen en curso.</p>
    @endif

    <x-ui.modal-registro-ingreso />
    <x-ui.modal-estudiante-ingresado />
    <x-ui.modal-no-habilitado />
    <x-ui.modal-central-riesgos />
    <x-ui.modal-registrar-tramposo :contexto="$modoVista === 'reportes' ? 'monitor' : $modoVista" :como-auxiliar="$this->registraComoAuxiliar" :evidencia-seleccionada="$this->evidenciaIncidencia" />
    <x-ui.modal-registrar-no-inscrito :contexto="$modoVista === 'reportes' ? 'monitor' : $modoVista" :como-auxiliar="$this->registraComoAuxiliar" :evidencia-seleccionada="$this->evidenciaIncidencia" />
    <x-ui.modal-opciones-rechazo />

    @if ($incidenciaRegistrada)
        <x-ui.modal-incidencia-registrada />
    @endif

</div>

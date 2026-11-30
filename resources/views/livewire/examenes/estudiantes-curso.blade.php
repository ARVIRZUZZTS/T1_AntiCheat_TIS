{{--
    @file    estudiantes-curso.blade.php
    @author  Diego Tejerina <josediegotejerinamolina@gmail.com>
    @created 2026-09-24
    @updated 2026-09-26
    @updated 2026-11-19
    @updated 2026-11-29

    @description
    Vista del componente Livewire EstudiantesCurso: encabezado del curso,
    buscador por nombre/código SIS, botones de filtro por estado con
    contadores y tabla de estudiantes con su estado de habilitación y
    observaciones de la central de riesgos. Incluye la integración del
    modal de deshabilitación de estudiantes.
    @changelog
    - 2026-09-24  [Diego Tejerina]  feat: creación inicial del componente.
    - 2026-09-25  [Diego Tejerina]  refactor: ajustes en la paginación y diseño responsivo.
    - 2026-09-26  [Alisson D. Alvarado]  feat: conexión del modal de deshabilitar estudiantes.
    - 2026-09-26  [Diego Tejerina]  feat: conexión del modal de habilitar estudiantes (#25).
    - 2026-10-08  [OchoaCesar]  chore: comentar encabezado original (movido a layout personalizado) por compatibilidad.
    @see  App\Livewire\Examenes\EstudiantesCurso
    @see  resources/views/components/ui/modal-deshabilitar.blade.php
    @see  resources/views/components/ui/modal-habilitar.blade.php
    - 2026-09-26  [Alisson D. Alvarado]  feat: el buscador adopta el parcial
      resources/views/partials/busqueda-estudiante.blade.php para sanear la entrada
      según el modo, compartido con la vista mock.

    @see  App\Livewire\Examenes\EstudiantesCurso
    @see  resources/views/components/ui/modal-deshabilitar.blade.php
    @see  resources/views/partials/busqueda-estudiante.blade.php

    @changelog (continúa arriba)
    - 2026-10-12  [Diego Tejerina]  feat: en mobile (`lg:hidden`) la tabla se
      reemplaza por una tarjeta por estudiante (avatar + nombre + código SIS,
      badges de estado/observación, motivo y la acción Habilitar/Deshabilitar
      abajo); desde `lg:` sigue siendo la tabla de siempre, sin cambios. Los
      datos de la tarjeta salen de los mismos closures $badge/$avatar/
      $acciones que ya arma $filas, no hay lógica nueva.
    - 2026-11-19  [Valery D. Ortuno P]  style: el nombre del estudiante va sin
      el avatar de iniciales ("Ver estudiantes" y "Habilitar estudiantes"), en
      la tabla y en las tarjetas de mobile; se quita el closure $avatar.
    - 2026-11-29  [Valery D. Ortuno P]  style: en mobile (debajo de `lg`)
      el buscador con los filtros se queda fijo debajo del header al bajar
      (`barra-fija`); en "Ver/Habilitar estudiantes" queda debajo del
      selector de curso, que tambien es fijo. Los filtros van en una fila con
      scroll de lado (como en Ver examenes) en vez de bajar a otra linea; el
      buscador y los filtros se ponen lado a lado desde `lg`.
--}}

@php
    use Illuminate\View\ComponentAttributeBag;
    use Illuminate\View\ComponentSlot;

    $entradasValidas = $mensajeError === '';
    $sinResultados = $entradasValidas && $busqueda !== '' && $this->estudiantes->total() === 0;

    // Solo el docente (no auxiliar) puede cambiar el estado de habilitacion.
    $esDocente = ! $this->esAuxiliar;

    $docenteNombre = trim(($curso->docente?->nombre_usuario ?? '') . ' ' . ($curso->docente?->apellido ?? ''));
    $subtitulo = collect([
        $docenteNombre !== '' ? 'Docente: ' . $docenteNombre : null,
        $curso->estado === 'EnCurso' ? 'En curso' : 'Finalizado',
    ])->filter()->implode(' · ');

    $estadoBadges = [
        'habilitado' => ['status-habilitado', 'Habilitado'],
        'deshabilitado' => ['status-no-habilitado', 'Deshabilitado'],
    ];

    // Sospechoso/Tramposo reutilizan los mismos tokens de color que ya usa
    // pages/monitoreo.blade.php, para que ambas pantallas se vean consistentes.
    $observacionBadges = [
        'sospechoso' => ['status-en-revision', 'Sospechoso'],
        'tramposo' => ['status-central-riesgos', 'Tramposo'],
        'pendiente' => ['status-pendiente', 'Pendiente'],
        'aula equivocada' => ['gray', 'Aula equivocada'],
    ];

    // Renderiza la vista de un componente anonimo a HTML usando el factory de
    // vistas, que ya tiene la plantilla cacheada. NO se usa `Blade::render()`
    // porque compila un archivo nuevo por llamada: dejaba `.blade.php` a medio
    // compilar en `storage/framework/views` y anadia trabajo en cada fila.
    $badge = function (?string $clave, array $mapa, string $vacio = 'Ninguna', string $tipoVacio = 'status-ya-registrado'): string {
        static $cache = [];

        [$tipo, $texto] = ($clave !== null && isset($mapa[$clave])) ? $mapa[$clave] : [$tipoVacio, $vacio];

        // `ComponentSlot` implementa `Htmlable`, asi que `{{ $slot }}` no vuelve
        // a escapar el texto: hay que escaparlo antes de construirlo.
        return $cache[$tipo . '|' . $texto] ??= view('components.ui.badge', [
            'type' => $tipo,
            'slot' => new ComponentSlot(e($texto)),
            'attributes' => new ComponentAttributeBag(),
        ])->render();
    };

    // Deshabilitado -> ofrece "Habilitar" (issue #25). Cualquier otro estado
    // (incluido null / sin fila todavia) -> ofrece "Deshabilitar" (issue #26),
    // igual que ya hacia antes de agregar el caso de #25.
    $acciones = function (string $sis, ?string $estado, bool $esDocente): string {
        if (! $esDocente) {
            $etiqueta = $estado === 'deshabilitado' ? 'Habilitar' : 'Deshabilitar';

            return '<span class="text-fg-disabled">' . $etiqueta . '</span>';
        }

        if ($estado === 'deshabilitado') {
            return '<button type="button" wire:click="abrirModalHabilitar(\'' . e($sis) . '\')" class="font-medium text-fg-brand hover:underline bg-transparent border-0 p-0 cursor-pointer text-sm">Habilitar</button>';
        }

        return '<button type="button" wire:click="abrirModalInhabilitar(\'' . e($sis) . '\')" class="font-medium text-fg-danger hover:underline bg-transparent border-0 p-0 cursor-pointer text-sm">Deshabilitar</button>';
    };

    $filas = [];
    if ($entradasValidas) {
                $filas = collect($this->estudiantes->items())
                    ->map(function (array $estudiante, int $indice) use ($badge, $acciones, $estadoBadges, $observacionBadges, $esDocente): array {
                $nombreCompleto = trim(($estudiante['nombre'] ?? '') . ' ' . ($estudiante['apellido'] ?? ''));
                $observacion = $estudiante['observacion'] ?? null;

                $rowClass = match ($observacion) {
                    'sospechoso' => 'bg-status-en-revision-bg',
                    'tramposo' => 'bg-status-central-riesgos-bg',
                    default => null,
                };

                $columnas = [
                    ['value' => (string) ($this->estudiantes->firstItem() + $indice)],
                    [
                        'heading' => true,
                        'html' => '<span class="font-semibold text-heading">' . e($nombreCompleto) . '</span>',
                    ],
                    ['html' => '<span class="font-mono">' . e($estudiante['sis'] ?? '—') . '</span>'],
                    ['html' => $badge($estudiante['estado'] ?? null, $estadoBadges, 'Sin estado', 'status-pendiente')],
                ];

                if (! $this->modoHabilitacion) {
                    $columnas[] = $estudiante['motivo'] ?? '—';
                    $columnas[] = ['html' => $badge($observacion, $observacionBadges)];
                }

                if (! $this->soloLectura) {
                    $columnas[] = ['html' => $acciones((string) ($estudiante['sis'] ?? ''), $estudiante['estado'] ?? null, $esDocente)];
                }

                return array_merge(['__rowClass' => $rowClass], $columnas);
            })
            ->values()
            ->all();
    }

    // Mismos datos que $filas, para las tarjetas de mobile (misma info que la
    // tabla: nombre + SIS, badges de estado/observación, motivo y la
    // acción Habilitar/Deshabilitar), reutilizando los closures de arriba
    // (su caché interna hace que repetir badges acá no sea costoso).
    $tarjetas = [];
    if ($entradasValidas) {
        $tarjetas = collect($this->estudiantes->items())
            ->map(function (array $estudiante) use ($badge, $acciones, $estadoBadges, $observacionBadges, $esDocente): array {
                $nombreCompleto = trim(($estudiante['nombre'] ?? '') . ' ' . ($estudiante['apellido'] ?? ''));
                $observacion = $estudiante['observacion'] ?? null;

                $cardClass = match ($observacion) {
                    'sospechoso' => 'bg-status-en-revision-bg',
                    'tramposo' => 'bg-status-central-riesgos-bg',
                    default => 'bg-neutral-primary-soft',
                };

                return [
                    'cardClass' => $cardClass,
                    'nombre' => $nombreCompleto,
                    'sis' => $estudiante['sis'] ?? '—',
                    'estadoHtml' => $badge($estudiante['estado'] ?? null, $estadoBadges, 'Sin estado', 'status-pendiente'),
                    'observacionHtml' => $badge($observacion, $observacionBadges),
                    'motivo' => $estudiante['motivo'] ?? null,
                    'accionesHtml' => $acciones((string) ($estudiante['sis'] ?? ''), $estudiante['estado'] ?? null, $esDocente),
                ];
            })
            ->values()
            ->all();
    }

    $estudianteModal = $sisModalAbierto
        ? collect($this->estudiantes->items())->first(fn ($e) => ($e['sis'] ?? '') === $sisModalAbierto)
        : null;

    $nombreModal = $estudianteModal
        ? trim(($estudianteModal['nombre'] ?? '') . ' ' . ($estudianteModal['apellido'] ?? ''))
        : '';
@endphp

<div class="flex min-w-0 flex-col lg:h-full lg:overflow-hidden" x-data="{ @include('partials.busqueda-estudiante') }">
    {{-- Encabezado --}}
    {{--
    <div class="shrink-0 flex items-start sm:items-center justify-between gap-3 px-4 sm:px-6 pb-4 border-b border-default bg-neutral-primary-soft" style="padding-top: max(1rem, env(safe-area-inset-top));">
        <div class="flex items-center gap-3 min-w-0">
            <a href="{{ route('materias') }}" class="shrink-0 inline-flex items-center justify-center w-9 h-9 rounded-full text-body hover:bg-neutral-secondary-medium hover:text-heading focus:outline-none" aria-label="Volver a materias">
                <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m15 19-7-7 7-7"/></svg>
            </a>
            <div class="min-w-0">
                <h1 class="text-xl sm:text-2xl font-semibold text-heading truncate">{{ $curso->nombre_curso }}</h1>
                @if ($subtitulo !== '')
                    <p class="text-sm text-muted truncate">{{ $subtitulo }}</p>
                @endif
            </div>
        </div>

        <x-ui.button variant="tertiary" pill class="shrink-0">
            <svg class="w-4 h-4 me-1.5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 16V4m0 0L8 8m4-4 4 4M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
            Cargar CSV
        </x-ui.button>
    </div>
    --}}

    {{-- Cuerpo --}}
    <div class="flex-1 min-w-0 lg:min-h-0 flex flex-col gap-4 p-4 sm:p-6 lg:overflow-hidden">
        {{-- Barra de busqueda + filtros --}}
        <div class="barra-fija min-w-0 shrink-0 bg-neutral-primary-soft border border-default rounded-base shadow-xs p-3 flex flex-col lg:flex-row lg:items-center gap-3">
            <div class="flex-1 min-w-0 lg:min-w-64">
                <x-ui.search-input
                    name="busqueda"
                    placeholder="Buscar por nombre o código SIS"
                    :show-button="false"
                    pill
                    wire:model.lazy="busqueda"
                    wireSubmit="buscar"
                    @input="$event.target.value = sanitizarBusqueda($event.target.value)"
                    x-bind:maxlength="maximoBusqueda()"
                />
            </div>

            <div class="flex w-full min-w-0 max-w-full gap-2 overflow-x-auto lg:w-auto *:shrink-0 *:whitespace-nowrap">
                @foreach ($this->filtros as $clave => $etiqueta)
                    @if (! $this->modoHabilitacion || in_array($clave, [App\Services\Examen\ListarEstudiantesCursoConEstadoService::FILTRO_TODOS, App\Services\Examen\ListarEstudiantesCursoConEstadoService::FILTRO_HABILITADOS, App\Services\Examen\ListarEstudiantesCursoConEstadoService::FILTRO_DESHABILITADOS], true))
                    <x-ui.button
                        :key="$clave"
                        :variant="$estado === $clave ? 'default' : 'tertiary'"
                        pill
                        size="sm"
                        wire:click="filtrar('{{ $clave }}')"
                    >
                        {{ $etiqueta }} {{ $this->conteos[$clave] }}
                    </x-ui.button>
                    @endif
                @endforeach
            </div>
        </div>

        @if (! $esDocente)
            <x-ui.alert type="warning" title="Modo solo lectura" class="shrink-0">
                Como auxiliar puedes consultar los filtros; el estado se edita desde la vista de examen.
            </x-ui.alert>
        @endif

        @if ($mensajeExito !== '')
            <x-ui.alert type="success" title="Listo" class="shrink-0">
                {{ $mensajeExito }}
            </x-ui.alert>
        @endif

        @if ($mensajeError)
            <x-ui.alert type="danger" title="Elemento inválido" class="shrink-0">
                {{ $mensajeError }}
            </x-ui.alert>
        @elseif ($sinResultados)
            <x-ui.alert title="Sin resultados" class="shrink-0">
                No se encontraron resultados para la búsqueda
            </x-ui.alert>
        @endif

        @if ($entradasValidas)
            <div class="flex-1 min-w-0 lg:min-h-0 lg:overflow-y-auto">
                {{-- Mobile: una tarjeta por estudiante en vez de la tabla
                     (que en una pantalla chica obligaba a scroll horizontal
                     con 7 columnas). Desde lg: vuelve a ser la tabla. --}}
                <div class="space-y-3 lg:hidden">
                    @foreach ($tarjetas as $tarjeta)
                        <div class="{{ $tarjeta['cardClass'] }} border border-default rounded-base shadow-xs p-4">
                            <div class="min-w-0">
                                <p class="font-semibold text-heading break-words">{{ $tarjeta['nombre'] }}</p>
                                <p class="text-sm text-muted break-all">{{ $tarjeta['sis'] }}</p>
                            </div>

                            <div class="mt-3 flex flex-wrap items-center gap-2">
                                {!! $tarjeta['estadoHtml'] !!}
                                @if (! $this->modoHabilitacion)
                                    {!! $tarjeta['observacionHtml'] !!}
                                @endif
                            </div>

                            @if (! $this->modoHabilitacion && $tarjeta['motivo'])
                                <p class="mt-2 text-sm text-body break-words">{{ $tarjeta['motivo'] }}</p>
                            @endif

                            @if (! $this->soloLectura)
                                <div class="mt-3 border-t border-default pt-3 text-end">
                                    {!! $tarjeta['accionesHtml'] !!}
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>

                <div class="hidden lg:block">
                    <x-ui.table
                        compact
                        :headers="$this->modoHabilitacion ? ['#', 'ESTUDIANTE', 'CÓDIGO SIS', 'ESTADO (EXAMEN ACTUAL)', 'ACCIONES'] : ($this->soloLectura ? ['#', 'ESTUDIANTE', 'CÓDIGO SIS', 'ESTADO (EXAMEN ACTUAL)', 'MOTIVO', 'OBSERVACIONES'] : ['#', 'ESTUDIANTE', 'CÓDIGO SIS', 'ESTADO (EXAMEN ACTUAL)', 'MOTIVO', 'OBSERVACIONES', 'ACCIONES'])"
                        :rows="$filas"
                    />
                </div>

                @if ($this->estudiantes->total() === 0 && ! $sinResultados)
                    <p class="text-sm text-muted mt-3">No hay estudiantes para mostrar.</p>
                @endif
            </div>

            @if ($this->estudiantes->total() > 0)
                {{-- Mobile: apilado (texto arriba, paginacion abajo, ambos centrados).
                     Desde lg: vuelve al layout de escritorio (texto a la izquierda
                     en absolute, paginacion centrada en la misma fila). --}}
                <div class="shrink-0 min-w-0 flex flex-col items-center gap-2 lg:relative lg:flex-row lg:items-center lg:justify-center lg:gap-0 lg:min-h-[2rem]">
                    <p class="text-sm text-muted text-center lg:absolute lg:left-0 lg:text-left">
                        Mostrando {{ $this->estudiantes->count() }} de {{ $this->estudiantes->total() }} estudiantes
                    </p>

                    @if ($this->estudiantes->lastPage() > 1)
                        {{-- Con muchas páginas, los botones (uno por página +
                             2 flechas) pueden no entrar en el ancho de la
                             card en mobile y desbordarse hacia los dos lados
                             en vez de quedarse adentro; con scroll propio no
                             se salen. --}}
                        <div class="w-full min-w-0 overflow-x-auto lg:w-auto lg:max-w-full">
                            <x-ui.pagination
                                class="w-max mx-auto"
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
        @endif

        {{-- Modal de deshabilitar estudiante (#26) --}}
        <x-ui.modal-deshabilitar
            :show="$sisModalAbierto !== null && $tipoModal === 'inhabilitar'"
            :nombre="$nombreModal"
            :sis="$sisModalAbierto ?? ''"
            :motivo="$motivoInhabilitacion"
            :error="$mensajeErrorModal"
            wire-model="motivoInhabilitacion"
            wire-close="cerrarModal"
            wire-confirm="confirmarInhabilitar"
        />

        {{-- Modal de habilitar estudiante (#25) --}}
        <x-ui.modal-habilitar
            :show="$sisModalAbierto !== null && $tipoModal === 'habilitar'"
            :nombre="$nombreModal"
            :sis="$sisModalAbierto ?? ''"
            :error="$mensajeErrorModal"
            wire-close="cerrarModal"
            wire-confirm="confirmarHabilitar"
        />
    </div>
</div>

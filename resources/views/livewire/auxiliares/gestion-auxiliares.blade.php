{{--
    @file    gestion-auxiliares.blade.php
    @author  David E. Chavez T. <virzuzz12345@gmail.com>
    @updated 2026-11-30

    Listado de auxiliares con búsqueda, filtro de estado y modal de detalle.

    @changelog
    - [ARVIRZUZZTS, David E. Chavez T.] Vista inicial y formulario de alta.
    - [Diego Tejerina] Alta en página independiente.
    - [Equipo T1] Estado según asignaciones activas.
    - [OchoaCesar] Filtros y modal de detalle.
    - [Valery D. Ortuno P] Diseño móvil y detalle de asignaciones.
--}}

@section('title', 'Auxiliares')

<div class="flex flex-col gap-6 px-[2vh] mt-[2vh]">
    {{-- Aviso de exito al volver de "Crear auxiliar" (viaja por la sesion). --}}
    @if (session('auxiliarCreado'))
        @php $creado = session('auxiliarCreado'); @endphp
        <div x-data="{ visible: true }" x-show="visible">
            @unless ($creado['credencialesEnviadas'])
                <x-ui.alert type="warning" title="Correo no enviado" class="mb-3">
                    No se pudo enviar el correo. Puedes reenviar las credenciales desde la lista de auxiliares.
                </x-ui.alert>
            @endunless

            <x-ui.alert type="success" title="Auxiliar creado">
                <p>Recuerda asignarlo a un curso o examen: sin asignación no podrá ver ningún examen.</p>
                <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                    <x-ui.button variant="default" class="justify-center"
                                 :href="route('auxiliares.asignar', ['auxiliar' => $creado['id']])">
                        Asignar ahora
                    </x-ui.button>
                    <x-ui.button variant="secondary" class="justify-center" x-on:click="visible = false">
                        Volver a la lista
                    </x-ui.button>
                </div>
            </x-ui.alert>
        </div>
    @endif

    {{-- Buscador automatico + filtros. "Crear auxiliar" ya no vive aca: es una
         subopcion del sidebar. --}}
    <div class="barra-fija bg-neutral-primary-soft border border-default rounded-base shadow-xs p-3 flex flex-col gap-3 lg:flex-row lg:items-center">
        <div class="flex-1 min-w-0">
            <x-ui.search-input name="busqueda-auxiliar" placeholder="Buscar por nombre, usuario, correo o carnet"
                :show-button="false" pill wire:model.live.debounce.300ms="busqueda" />
        </div>

        <div class="flex gap-2 overflow-x-auto lg:shrink-0 *:shrink-0 *:whitespace-nowrap" role="group" aria-label="Filtro de estado">
            @foreach (['todos' => 'Todos', 'Activo' => 'Activo', 'Inactivo' => 'Inactivo'] as $valor => $etiqueta)
                <x-ui.button type="button" variant="{{ $filtroEstado === $valor ? 'default' : 'secondary' }}"
                             wire:click="filtrarEstado('{{ $valor }}')">
                    {{ $etiqueta }}
                </x-ui.button>
            @endforeach
        </div>
    </div>

    <div class="bg-neutral-primary-soft border border-default rounded-base shadow-xs p-4 md:p-6">
        <h3 class="text-lg font-semibold text-heading mb-4">Auxiliares</h3>

        @php
            // Celdas largas (nombre, usuario) con ancho acotado y
            // quiebre de texto para que la tabla no desborde el ancho.
            $filas = $auxiliares->map(function (array $a) {
                $badge = $a['coordinador']
                    ? '<span class="ms-2 inline-flex items-center rounded-full bg-brand-softer px-2 py-0.5 text-xs font-medium text-fg-brand align-middle">Coordinador</span>'
                    : '';
                $datos = [];
                if ($a['tipo'] !== '') {
                    $datos[] = 'Tipo: '.e($a['tipo']);
                }
                if ($a['codigoSis'] !== '') {
                    $datos[] = 'Código: '.e($a['codigoSis']);
                }
                $datosHtml = $datos === []
                    ? ''
                    : '<span class="mt-0.5 block text-xs text-body-subtle">'.implode(' · ', $datos).'</span>';
                $nombreHtml = '<span class="font-medium text-heading break-words">'.e($a['nombreCompleto']).'</span>'.$badge.$datosHtml;

                $usuarioHtml = '<span class="break-all">'.e($a['usuario']).'</span>';

                $verDetalle = '<button type="button" wire:click="verDetalle('.$a['id'].')" aria-label="Ver detalle de '.e($a['nombreCompleto']).'" aria-haspopup="dialog" class="inline-flex min-h-11 shrink-0 items-center px-2 text-sm font-medium text-fg-brand underline-offset-2 hover:underline focus:rounded-base focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-medium">Ver detalle</button>';

                return [
                    ['html' => '<div class="min-w-[9rem] max-w-[14rem]">'.$nombreHtml.'</div>'],
                    ['html' => '<div class="max-w-[12rem]">'.$usuarioHtml.'</div>'],
                    $a['estadoEtiqueta'],
                    ['html' => $verDetalle],
                ];
            })->toArray();
        @endphp

        <x-ui.lista-tarjetas>
            @forelse ($auxiliares as $a)
                @php
                    $datos = array_filter([
                        $a['tipo'] !== '' ? 'Tipo: '.$a['tipo'] : '',
                        $a['codigoSis'] !== '' ? 'Código: '.$a['codigoSis'] : '',
                    ]);
                @endphp
                <x-ui.tarjeta-lista :titulo="$a['nombreCompleto']" :subtitulo="implode(' · ', $datos)"
                    wire:key="auxiliar-tarjeta-{{ $a['id'] }}">
                    @if ($a['coordinador'])
                        <x-slot:etiqueta>
                            <span class="inline-flex items-center rounded-full bg-brand-softer px-2 py-0.5 text-xs font-medium text-fg-brand">Coordinador</span>
                        </x-slot:etiqueta>
                    @endif

                    <x-ui.dato-tarjeta etiqueta="Usuario" class="break-all">{{ $a['usuario'] }}</x-ui.dato-tarjeta>
                    <x-ui.dato-tarjeta etiqueta="Estado">{{ $a['estadoEtiqueta'] }}</x-ui.dato-tarjeta>

                    <x-slot:acciones>
                        <x-ui.button variant="default" class="min-h-11 w-full justify-center"
                                     wire:click="verDetalle({{ $a['id'] }})"
                                     aria-label="Ver detalle de {{ $a['nombreCompleto'] }}" aria-haspopup="dialog">
                            Ver detalle
                        </x-ui.button>
                    </x-slot:acciones>
                </x-ui.tarjeta-lista>
            @empty
                <x-ui.tarjeta-vacia>No hay auxiliares registrados</x-ui.tarjeta-vacia>
            @endforelse
        </x-ui.lista-tarjetas>

        <div class="hidden lg:block">
            <x-ui.table compact empty="No hay auxiliares registrados"
                :headers="['Auxiliar', 'Usuario', 'Estado', 'Acciones']"
                :rows="$filas" />
        </div>
    </div>

    <x-ui.modal-detalle-auxiliar
        :abierto="$detalleAbierto"
        :auxiliar="$detalleAuxiliar"
        :cursos="$detalleCursos"
    />
</div>

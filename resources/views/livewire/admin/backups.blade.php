{{--
    @file    backups.blade.php
    @author  T1 - Tech One SRL
    @created 2026-11-30

    @description
    Vista de la sección "Backups" del administrador. El respaldo dejó de ser
    automático: el botón "Crear backup" genera uno a mano y la tabla lista los
    existentes (fecha, tamaño, autor) con descarga. Cada backup queda en la
    bitácora. Lógica en App\Livewire\Admin\Backups y GestionarRespaldosService.
--}}
@section('title', 'Backups')
@section('subtitle', 'Respaldos de la base de datos')

<div class="flex flex-col gap-4 px-4 py-4 sm:px-6 sm:py-6 lg:px-8">
    @if ($mensaje !== '')
        <x-ui.alert type="success" title="Listo">{{ $mensaje }}</x-ui.alert>
    @endif
    @if ($error !== '')
        <x-ui.alert type="danger" title="Error">{{ $error }}</x-ui.alert>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3 bg-neutral-primary-soft border border-default rounded-base shadow-xs p-4">
        <div>
            <p class="text-sm font-medium text-heading">Respaldo manual</p>
            <p class="text-sm text-body">El respaldo automático está desactivado. Crea uno cuando lo necesites.</p>
        </div>
        <x-ui.button type="button" wire:click="crear" wire:loading.attr="disabled" wire:target="crear">
            <span wire:loading.remove wire:target="crear">Crear backup</span>
            <span wire:loading wire:target="crear">Generando…</span>
        </x-ui.button>
    </div>

    <x-ui.table compact :headers="['ARCHIVO', 'FECHA', 'TAMAÑO', 'CREADO POR', 'ACCIONES']">
        <x-slot:body>
            @forelse ($respaldos as $r)
                <tr wire:key="backup-{{ $r['archivo'] }}" @class(['bg-neutral-primary', 'border-b border-default' => ! $loop->last])>
                    <th scope="row" class="px-4 py-2.5 font-medium text-heading break-all">{{ $r['archivo'] }}</th>
                    <td class="px-4 py-2.5 text-body whitespace-nowrap">{{ $r['fecha'] ?? '—' }}</td>
                    <td class="px-4 py-2.5 text-body whitespace-nowrap">{{ $r['tamanoLegible'] }}</td>
                    <td class="px-4 py-2.5 text-body">{{ $r['autor'] }}</td>
                    <td class="px-4 py-2.5">
                        <x-ui.button size="sm" variant="secondary"
                                     :href="route('admin.backups.descargar', ['archivo' => $r['archivo']])">
                            Descargar
                        </x-ui.button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="px-4 py-8 text-center text-sm text-body">Todavía no hay respaldos.</td>
                </tr>
            @endforelse
        </x-slot:body>
    </x-ui.table>
</div>

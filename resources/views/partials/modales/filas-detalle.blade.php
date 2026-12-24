{{--
    @file    filas-detalle.blade.php
    @author  David E. Chavez T. <virzuzz12345@gmail.com>
    Filas de etiqueta y valor para modales; el valor es una expresión Alpine.

    @changelog
    - [David E. Chavez T.] Parcial compartido de detalle.
--}}

@php $filas = $filas ?? []; @endphp

<div class="space-y-2 rounded-base border border-default bg-neutral-secondary-soft p-4">
    @foreach ($filas as $fila)
        <div class="flex items-center justify-between gap-3 text-sm" @if (! empty($fila['show'])) x-show="{{ $fila['show'] }}" x-cloak @endif>
            <span class="text-body">{{ $fila['label'] }}</span>
            <span class="text-right font-semibold text-heading" x-text="{{ $fila['valor'] }}"></span>
        </div>
    @endforeach
</div>

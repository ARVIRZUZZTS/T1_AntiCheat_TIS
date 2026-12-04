{{--
    @file    tarjeta-lista.blade.php
    @author  Valery D. Ortuno P <valerydariana98@gmail.com>
    Tarjeta móvil con datos, aviso y acciones opcionales.
    Los atributos se aplican al elemento de lista para Livewire y Alpine.

    @changelog
    - [Valery D. Ortuno P] Tarjeta adaptable para listas móviles.
--}}

@props([
    'titulo',
    'subtitulo' => '',
])

<li {{ $attributes->merge(['class' => 'flex min-w-0 flex-col gap-3 rounded-base border border-default bg-neutral-primary-soft p-4 shadow-xs']) }}>
    <div class="min-w-0">
        <p class="wrap-break-word text-sm font-semibold text-heading">{{ $titulo }}</p>
        @if ($subtitulo !== '')
            <p class="mt-0.5 wrap-break-word text-xs text-body">{{ $subtitulo }}</p>
        @endif
        @if (isset($etiqueta) && $etiqueta->isNotEmpty())
            <div class="mt-1.5">{{ $etiqueta }}</div>
        @endif
    </div>

    @if ($slot->isNotEmpty())
        <dl class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
            {{ $slot }}
        </dl>
    @endif

    @if (isset($aviso) && $aviso->isNotEmpty())
        {{ $aviso }}
    @endif

    @if (isset($acciones) && $acciones->isNotEmpty())
        <div class="flex flex-col gap-2 border-t border-default pt-3">
            {{ $acciones }}
        </div>
    @endif
</li>

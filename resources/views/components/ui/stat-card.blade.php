{{--
    @file    stat-card.blade.php
    @author  Diego Tejerina <josediegotejerinamolina@gmail.com>
    Tarjeta de métrica con icono opcional y soporte de valores dinámicos.

    @changelog
    - [Diego Tejerina] Tarjeta de métricas compartida.
    - [Alex Candia] Slot para métricas dinámicas con Alpine.
--}}

@props([
    'value' => null,
    'label' => null,
    'tone' => 'brand',
    'labelFirst' => false,
    'nowrap' => false,
])

@php
    $tones = [
        'brand'   => 'text-fg-brand',
        'success' => 'text-fg-success',
        'danger'  => 'text-fg-danger-strong',
        'warning' => 'text-fg-warning',
    ];
    $colorTexto = $tones[$tone] ?? $tones['brand'];
@endphp

<div {{ $attributes->merge(['class' => 'flex items-center justify-between gap-3 bg-neutral-primary-soft p-4 sm:p-6 border border-default rounded-base shadow-xs min-w-0']) }}>
    <div class="min-w-0">
        @if ($labelFirst)
            <p class="text-sm text-body truncate">{{ $label }}</p>
            <p @class(['font-semibold text-sm sm:text-base' => $nowrap, 'text-lg sm:text-2xl' => ! $nowrap, $colorTexto => true, 'whitespace-nowrap overflow-hidden' => $nowrap])>
                @isset($metric)
                    {{ $metric }}
                @else
                    {{ $value }}
                @endisset
            </p>
        @else
            <p @class(['font-semibold text-xl sm:text-3xl truncate' => true, $colorTexto => true, 'whitespace-nowrap overflow-hidden' => $nowrap])>
                @isset($metric)
                    {{ $metric }}
                @else
                    {{ $value }}
                @endisset
            </p>
            <p class="text-sm text-body truncate">{{ $label }}</p>
        @endif
    </div>
    @isset($icon)
        <span class="shrink-0 flex items-center justify-center size-10 sm:size-12 rounded-base bg-neutral-secondary-soft {{ $colorTexto }}">
            {{ $icon }}
        </span>
    @endisset
</div>

{{--
    @file    card.blade.php
    @author  Alex Candia <alex.leonar.candia@gmail.com>
    Tarjeta estática o enlazada; el efecto hover se aplica solo al enlace.

    @changelog
    - [Alex Candia] Componente inicial.
    - [Diego Tejerina] Efecto hover solo para tarjetas enlazadas.
--}}

@props(['href' => null, 'title' => null])

@php
    $classes = 'bg-neutral-primary-soft block max-w-sm p-6 border border-default rounded-base shadow-xs'
        . ($href ? ' hover:bg-neutral-secondary-medium' : '');
@endphp

@if ($href)
    <a {{ $attributes->merge(['href' => $href, 'class' => $classes]) }}>
@else
    <div {{ $attributes->merge(['class' => $classes]) }}>
@endif
    @if ($title)
        <h5 class="mb-3 text-2xl font-semibold tracking-tight leading-8 text-heading">{{ $title }}</h5>
    @endif
    @if ($slot->isNotEmpty())
        <div class="text-body">
            {{ $slot }}
        </div>
    @endif
@if ($href)
    </a>
@else
    </div>
@endif

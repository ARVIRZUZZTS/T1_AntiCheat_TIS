{{--
    @file    avatar.blade.php
    @author  Alisson D. Alvarado <alvaradoalissondalet@gmail.com>
    Avatar circular con imagen o iniciales y tonos de estado.

    @changelog
    - [Alisson D. Alvarado] Componente inicial.
    - [Diego Tejerina] Límite de iniciales y contraste del avatar.
--}}

@props([
    'name' => '',
    'src' => null,
    'size' => 'md',
    'alt' => null,
    'tone' => 'default',
])

@php
    $sizes = [
        'sm' => 'w-8 h-8 text-xs',
        'md' => 'w-10 h-10 text-sm',
        'lg' => 'w-14 h-14 text-base',
        'xl' => 'w-20 h-20 text-lg',
    ];

    $tones = [
        'default' => 'bg-brand-softer text-fg-brand',
        'sospechoso' => 'bg-status-en-revision-bg text-status-en-revision-fg',
        'tramposo' => 'bg-status-central-riesgos-bg text-status-central-riesgos-fg',
    ];

    // Siempre 2 iniciales como máximo (primera letra del primer y del último
    // nombre/apellido), nunca una por cada palabra: con nombres compuestos
    // ("Maria Fernanda Gutierrez Soliz") el circulo quedaba con 3 o 4 letras
    // amontonadas en vez de las 2 que el diseño espera.
    $palabras = $name !== '' ? array_values(array_filter(preg_split('/\s+/', trim($name)))) : [];
    $primerasLetras = array_map(fn ($palabra) => strtoupper(mb_substr($palabra, 0, 1)), $palabras);
    $initials = match (count($primerasLetras)) {
        0 => '',
        1 => $primerasLetras[0],
        default => $primerasLetras[0] . end($primerasLetras),
    };
@endphp

@if ($src)
    <img {{ $attributes->merge(['class' => 'relative inline-block object-cover rounded-full ' . ($sizes[$size] ?? $sizes['md'])]) }}
         src="{{ $src }}" alt="{{ $alt ?? $name }}" />
@else
    <div {{ $attributes->merge(['class' => 'relative inline-flex items-center justify-center overflow-hidden rounded-full font-medium ring-2 ring-neutral-primary ' . ($sizes[$size] ?? $sizes['md']) . ' ' . ($tones[$tone] ?? $tones['default'])]) }}>
        <span>{{ $initials }}</span>
    </div>
@endif

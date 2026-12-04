{{--
    @file    dato-tarjeta.blade.php
    @author  Valery D. Ortuno P <valerydariana98@gmail.com>
    Dato con etiqueta para tarjetas de lista; `completo` ocupa todo el ancho.

    @changelog
    - [Valery D. Ortuno P] Componente para listas en móvil.
--}}

@props([
    'etiqueta',
    'completo' => false,
])

<div @class(['min-w-0', 'col-span-2' => $completo])>
    <dt class="text-xs font-medium text-muted">{{ $etiqueta }}</dt>
    <dd {{ $attributes->merge(['class' => 'mt-0.5 wrap-break-word text-body']) }}>{{ $slot }}</dd>
</div>

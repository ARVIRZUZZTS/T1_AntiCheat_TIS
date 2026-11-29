{{--
    @file    dato-tarjeta.blade.php
    @author  Valery D. Ortuno P <valerydariana98@gmail.com>
    @created 2026-11-29

    @description
    Un dato dentro de x-ui.tarjeta-lista: la etiqueta (el encabezado de la
    columna de la tabla) arriba y el valor debajo. Ocupa media tarjeta; con
    `completo` ocupa todo el ancho, para valores largos como correos o listas
    de asignaciones que en media tarjeta se cortarian en muchas lineas.

    @changelog
    - 2026-11-29  [Valery D. Ortuno P]  feat: creacion inicial (vista mobile de
      las listas de eliminar, archivar y auxiliares).

    @see  resources/views/components/ui/tarjeta-lista.blade.php
--}}

@props([
    'etiqueta',
    'completo' => false,
])

<div @class(['min-w-0', 'col-span-2' => $completo])>
    <dt class="text-xs font-medium text-muted">{{ $etiqueta }}</dt>
    <dd {{ $attributes->merge(['class' => 'mt-0.5 wrap-break-word text-body']) }}>{{ $slot }}</dd>
</div>

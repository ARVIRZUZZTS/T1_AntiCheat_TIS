{{--
    @file    tarjeta-lista.blade.php
    @author  Valery D. Ortuno P <valerydariana98@gmail.com>
    @created 2026-11-29

    @description
    Tarjeta de una fila de tabla en pantallas chicas, con el mismo orden en
    todas las listas: titulo (la primera columna), subtitulo opcional y la
    etiqueta opcional (por ejemplo "Coordinador"); debajo los datos del resto
    de columnas en dos columnas (slot por defecto, con x-ui.dato-tarjeta); el
    aviso de bloqueo si lo hay (slot `aviso`) y al final la accion a todo el
    ancho (slot `acciones`), separada por una linea.

    Los atributos (wire:key, x-show, data-*) pasan al <li>, para que la tarjeta
    se oculte o se identifique igual que su fila de la tabla.

    @changelog
    - 2026-11-29  [Valery D. Ortuno P]  feat: creacion inicial (vista mobile de
      las listas de eliminar, archivar y auxiliares).

    @see  resources/views/components/ui/lista-tarjetas.blade.php
    @see  resources/views/components/ui/dato-tarjeta.blade.php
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

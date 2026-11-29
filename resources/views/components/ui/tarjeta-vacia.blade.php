{{--
    @file    tarjeta-vacia.blade.php
    @author  Valery D. Ortuno P <valerydariana98@gmail.com>
    @created 2026-11-29

    @description
    Mensaje de lista vacia dentro de x-ui.lista-tarjetas: el mismo texto que la
    fila vacia de la tabla, ocupando todo el ancho de la lista. Los atributos
    (x-show, x-cloak) pasan al <li>.

    @changelog
    - 2026-11-29  [Valery D. Ortuno P]  feat: creacion inicial (vista mobile de
      las listas de eliminar, archivar y auxiliares).

    @see  resources/views/components/ui/lista-tarjetas.blade.php
--}}

<li {{ $attributes->merge(['class' => 'col-span-full rounded-base border border-default bg-neutral-primary-soft p-8 text-center text-sm text-body shadow-xs']) }}>
    {{ $slot }}
</li>

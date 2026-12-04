{{--
    @file    tarjeta-vacia.blade.php
    @author  Valery D. Ortuno P <valerydariana98@gmail.com>
    Mensaje de lista vacía que ocupa todo el ancho de las tarjetas.

    @changelog
    - [Valery D. Ortuno P] Estado vacío para listas móviles.
--}}

<li {{ $attributes->merge(['class' => 'col-span-full rounded-base border border-default bg-neutral-primary-soft p-8 text-center text-sm text-body shadow-xs']) }}>
    {{ $slot }}
</li>

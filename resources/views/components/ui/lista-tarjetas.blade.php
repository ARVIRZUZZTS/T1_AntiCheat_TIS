{{--
    @file    lista-tarjetas.blade.php
    @author  Valery D. Ortuno P <valerydariana98@gmail.com>
    Lista de tarjetas para móviles y tabletas; desde `lg` se muestra la tabla.

    @changelog
    - [Valery D. Ortuno P] Lista adaptable para pantallas pequeñas.
--}}

<ul {{ $attributes->merge(['class' => 'grid gap-3 md:grid-cols-2 lg:hidden']) }}>
    {{ $slot }}
</ul>

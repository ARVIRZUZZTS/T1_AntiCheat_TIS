{{--
    @file    lista-tarjetas.blade.php
    @author  Valery D. Ortuno P <valerydariana98@gmail.com>
    @created 2026-11-29

    @description
    Lista de tarjetas que reemplaza a una tabla en pantallas chicas: una
    columna en celular, dos en tablet y se oculta desde `lg`, donde la pagina
    muestra su tabla. Se corta en `lg` porque ahi el sidebar deja de ser un
    menu desplegable y la tabla vuelve a tener ancho suficiente. Cada elemento
    es un x-ui.tarjeta-lista (o x-ui.tarjeta-vacia).

    @changelog
    - 2026-11-29  [Valery D. Ortuno P]  feat: creacion inicial (vista mobile de
      las listas de eliminar, archivar y auxiliares).

    @see  resources/views/components/ui/tarjeta-lista.blade.php
    @see  resources/views/components/ui/tarjeta-vacia.blade.php
--}}

<ul {{ $attributes->merge(['class' => 'grid gap-3 md:grid-cols-2 lg:hidden']) }}>
    {{ $slot }}
</ul>

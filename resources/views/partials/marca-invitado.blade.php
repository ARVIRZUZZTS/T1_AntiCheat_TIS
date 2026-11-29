{{--
    @file    marca-invitado.blade.php
    @author  T1 - Tech One SRL
    @created 2026-10-17
    @updated 2026-10-17
    @updated 2026-11-29
    @description Panel de marca reutilizado por las pantallas invitadas.
    @changelog
    - 2026-11-29  [Valery D. Ortuno P]  style: en mobile (debajo de `lg`) solo
      se ven el logo grande y centrado, el titulo debajo y la linea roja; la
      descripcion, las cifras y el pie quedan desde `lg`, donde el panel ocupa
      media pantalla.
--}}
@props([
    'titulo1' => 'Control de Ingreso',
    'titulo2' => 'a Exámenes masivos',
    'descripcion' => '',
    'stats' => false,
    'pie' => true,
])

<div class="flex h-full flex-col justify-between px-4 pt-10 pb-8 sm:px-6 lg:p-12">
    <div>
        <div class="flex flex-col items-center text-center lg:block lg:text-left">
            <span class="inline-flex shrink-0 items-center justify-center w-24 h-24 p-3 lg:w-12 lg:h-12 lg:p-1.5 bg-neutral-primary rounded-2xl lg:rounded-base shadow-sm lg:shadow-none">
                <img src="{{ asset('fcytLogo.svg') }}" alt="Logo FCyT" class="h-16 lg:h-8 w-auto">
            </span>
            <h1 class="mt-5 text-2xl lg:mt-6 lg:text-3xl font-semibold leading-tight">
                {{ $titulo1 }} <span class="block">{{ $titulo2 }}</span>
            </h1>
            <div class="mt-3 h-1 w-16 bg-danger"></div>
        </div>
        @if ($descripcion)
            <p class="mt-4 hidden text-sm text-brand-subtle lg:block">{{ $descripcion }}</p>
        @endif
        @if ($stats)
            <div class="mt-8 hidden gap-6 text-sm lg:flex">
                <div><strong class="block text-lg">&lt; 5 s</strong>respuesta</div>
                <div><strong class="block text-lg">100 %</strong>cobertura</div>
                <div><strong class="block text-lg">24/7</strong>disponible</div>
            </div>
        @endif
    </div>
    <p class="mt-8 hidden text-xs text-brand-subtle lg:block">Departamento de Informática y Sistemas — CPTIS-452026-2026</p>
</div>

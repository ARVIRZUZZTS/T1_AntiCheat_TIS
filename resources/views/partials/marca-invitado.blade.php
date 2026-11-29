{{--
    @file    marca-invitado.blade.php
    @author  T1 - Tech One SRL
    @created 2026-10-17
    @updated 2026-10-17
    @description Panel de marca reutilizado por las pantallas invitadas.
--}}
@props([
    'titulo1' => 'Control de Ingreso',
    'titulo2' => 'a Exámenes masivos',
    'descripcion' => '',
    'stats' => false,
    'pie' => true,
])

<div class="flex h-full flex-col items-center justify-center p-8 text-center lg:items-start lg:p-12 lg:text-left">
    <div class="w-full max-w-md lg:max-w-none">
        <span class="mx-auto inline-flex h-14 w-14 items-center justify-center rounded-base bg-neutral-primary p-2 lg:mx-0">
            <img src="{{ asset('fcytLogo.svg') }}" alt="Logo FCyT" class="h-9 w-auto">
        </span>
        <h1 class="mt-5 text-3xl font-semibold leading-tight sm:text-4xl">
            {{ $titulo1 }} <span class="block">{{ $titulo2 }}</span>
        </h1>
        <div class="mx-auto mt-3 h-1 w-14 bg-danger lg:mx-0"></div>
        @if ($descripcion)
            <p class="mt-4 text-sm text-brand-subtle">{{ $descripcion }}</p>
        @endif
        @if ($stats)
            <div class="mt-8 flex justify-center gap-6 text-sm lg:justify-start">
                <div><strong class="block text-lg">&lt; 5 s</strong>respuesta</div>
                <div><strong class="block text-lg">100 %</strong>cobertura</div>
                <div><strong class="block text-lg">24/7</strong>disponible</div>
            </div>
        @endif
    </div>
    @if ($pie)
        <p class="mt-8 text-xs text-brand-subtle">Departamento de Informática y Sistemas — CPTIS-452026-2026</p>
    @endif
</div>

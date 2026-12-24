{{--
    @file    page-header.blade.php
    @author  Diego Tejerina <josediegotejerinamolina@gmail.com>
    @updated 2026-11-29

    Encabezado compartido con navegación, título y acciones opcionales.
    El layout mide su altura para ubicar los buscadores fijos.

    @changelog
    - [Diego Tejerina] Encabezado común y navegación móvil.
    - [Valery D. Ortuno P] Medición para buscadores fijos.
--}}

@props([
    'title' => null,
    'subtitle' => null,
    'back' => null,
])

<header data-header-pagina class="sticky top-0 z-20 shrink-0 bg-neutral-primary-soft border-b border-default">
    <div class="flex items-center gap-3 px-4 py-3 sm:px-6 lg:px-8">
        @if ($back)
            <a href="{{ $back }}" aria-label="Volver"
               class="shrink-0 inline-flex items-center justify-center w-10 h-10 rounded-full text-body hover:bg-neutral-secondary-medium hover:text-heading focus:outline-none">
                <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m15 19-7-7 7-7"/></svg>
            </a>
        @else
            <button type="button" data-drawer-target="sidebar" data-drawer-toggle="sidebar" aria-controls="sidebar"
                    class="lg:hidden shrink-0 inline-flex items-center justify-center w-10 h-10 rounded-base text-fg-brand hover:bg-neutral-secondary-medium focus:outline-none">
                <span class="sr-only">Abrir menú</span>
                <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-width="2" d="M5 7h14M5 12h14M5 17h10"/></svg>
            </button>
        @endif

        <div class="min-w-0 flex-1">
            <h1 class="text-lg sm:text-2xl font-bold text-heading truncate">{{ $title }}</h1>
            @if ($subtitle)
                <p class="text-sm text-muted truncate">{{ $subtitle }}</p>
            @endif
        </div>

        @isset($actions)
            <div class="shrink-0">{{ $actions }}</div>
        @endisset
    </div>
</header>

{{--
    @file    app.blade.php
    @author  David E. Chavez T. <virzuzz12345@gmail.com>
    @updated 2026-11-29

    Layout principal del panel con navegación, encabezado y contenido adaptable.
    Flowbite se reinicializa tras las navegaciones y actualizaciones de Livewire.

    @changelog
    - [David E. Chavez T.] Estructura inicial del panel.
    - [OchoaCesar] Encabezado personalizado y token CSRF.
    - [Diego Tejerina] Navegación Livewire y ajustes de distribución y desplazamiento.
    - [Valery D. Ortuno P] Encabezado y selectores fijos en móvil.
--}}

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="overflow-x-hidden">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', $title ?? config('app.name'))</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @livewireStyles
    </head>
    <body class="bg-surface-page text-heading antialiased overflow-x-clip">
        <div class="flex">
            <x-ui.sidebar title-main="Control de Ingreso" title-sub="Exámenes masivos" :items="$sidebarItems ?? []" />

            <div class="flex-1 min-w-0 flex flex-col lg:h-screen">
                @if (isset($slot))
                    <x-ui.page-header
                        :title="$title ?? config('app.name')"
                        :subtitle="$subtitle ?? null"
                        :back="$backRoute ?? null"
                    />

                    <main class="flex-1 min-w-0 lg:min-h-0 lg:overflow-hidden">
                        {{ $slot }}
                    </main>
                @else
                    @hasSection('header')
                        @yield('header')
                    @else
                        <x-ui.page-header
                            :title="trim($__env->yieldContent('title', config('app.name')))"
                            :subtitle="$__env->yieldContent('subtitle') ?: null"
                            :back="$__env->yieldContent('back-route') ?: ($backRoute ?? null)"
                        >
                            @hasSection('header-actions')
                                <x-slot:actions>@yield('header-actions')</x-slot:actions>
                            @endif
                        </x-ui.page-header>
                    @endif

                    <main class="flex-1 min-w-0 lg:min-h-0 lg:overflow-y-auto">
                        @yield('content')
                    </main>
                @endif
            </div>
        </div>

        @livewireScripts
        <script src="https://cdn.jsdelivr.net/npm/flowbite@4.0.1/dist/flowbite.min.js"></script>
        <script>
            // El drawer (y cualquier otro componente JS de Flowbite) solo se
            // inicializa una vez, al cargar la pagina. Una navegacion con
            // wire:navigate reemplaza el <body> sin recargar el script, y un
            // morph de Livewire puede volver a pintar el boton hamburguesa o
            // el propio drawer; sin reinicializar, esos elementos quedan sin
            // su listener de Flowbite y dejan de abrir/cerrar.
            document.addEventListener('livewire:navigated', function () {
                if (window.initFlowbite) {
                    window.initFlowbite();
                }
            });

            // Alto del header de la pagina en --alto-header y del selector fijo
            // (si la pantalla tiene) en --alto-selector: los buscadores con
            // `barra-fija` se pegan debajo de ambos. Cambia si hay subtitulo o
            // si el titulo cambia de tamano (text-lg en mobile, text-2xl en sm).
            (function () {
                var barras = [
                    ['[data-header-pagina]', '--alto-header'],
                    ['[data-selector-fijo]', '--alto-selector'],
                ];
                var observador = window.ResizeObserver ? new ResizeObserver(medirBarras) : null;

                function medirBarras() {
                    barras.forEach(function (barra) {
                        var elemento = document.querySelector(barra[0]);
                        document.documentElement.style.setProperty(barra[1], (elemento ? elemento.offsetHeight : 0) + 'px');
                    });
                }

                function observarBarras() {
                    medirBarras();
                    if (observador) {
                        observador.disconnect();
                        barras.forEach(function (barra) {
                            var elemento = document.querySelector(barra[0]);
                            if (elemento) {
                                observador.observe(elemento);
                            }
                        });
                    }
                }

                observarBarras();
                document.addEventListener('livewire:navigated', observarBarras);
            })();

            document.addEventListener('livewire:init', function () {
                Livewire.hook('morph.updated', function () {
                    if (window.initFlowbite) {
                        window.initFlowbite();
                    }
                });
            });
        </script>
    </body>
</html>

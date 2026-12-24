{{--
    @file    curso-ver.blade.php
    @author  OchoaCesar <cesareduardonick@gmail.com>
    @author  Diego Tejerina <josediegotejerinamolina@gmail.com>
    @updated 2026-11-30

    Vista de estudiantes o habilitaciones con selector de curso.

    @changelog
    - [OchoaCesar, Diego Tejerina] Contenido compartido y selector de curso.
    - [Alex Candia] Vistas de estudiantes y habilitaciones.
    - [Valery D. Ortuno P] Selector móvil y estado sin cursos.
--}}

@extends('layouts.app')

@section('title', $titulo)

@section('content')
    @if (session('mensaje'))
        <x-ui.modal-aviso :mensaje="session('mensaje')" />
    @endif

    <div @class([
        'px-4 pt-3 sm:px-6 sm:pt-6 lg:px-8',
        'selector-fijo max-lg:-mb-2 max-lg:bg-surface-page max-lg:pb-2' => $cursoSeleccionado,
    ]) @if ($cursoSeleccionado) data-selector-fijo @endif>
        @if ($cursos->isEmpty())
            <p class="mx-auto max-w-2xl rounded-base border border-default bg-neutral-primary-soft p-8 text-center text-sm text-body shadow-xs">
                {{ $mensajeSinCursos ?? 'No tienes cursos registrados.' }}
            </p>
        @else
            <form method="GET" action="{{ $accionUrl }}"
                  class="mx-auto max-w-2xl rounded-base border border-default bg-neutral-primary-soft p-3 shadow-xs sm:p-4 lg:mx-0">
                <x-ui.select
                    label="Curso y gestión"
                    name="curso"
                    :options="$cursos->mapWithKeys(fn ($curso) => [
                        $curso->id_curso => $curso->nombre_curso.($curso->gestion ? ' - '.$curso->gestion : ''),
                    ])->all()"
                    :selected="$cursoSeleccionado?->id_curso"
                    placeholder="Seleccione un curso"
                    class="min-w-0 max-w-full"
                    onchange="this.form.submit()"
                />
                <noscript>
                    <div class="mt-3">
                        <x-ui.button type="submit">Ver</x-ui.button>
                    </div>
                </noscript>
            </form>
        @endif
    </div>

    @if ($cursoSeleccionado)
        @include('partials.curso-contenido', [
            'curso' => $cursoSeleccionado,
            'soloTab' => $soloTab,
        ])
    @elseif ($cursos->isNotEmpty())
        <p class="mx-auto mt-4 max-w-2xl px-4 text-sm text-body sm:px-6 lg:mx-0 lg:px-8">
            Elige un curso para continuar.
        </p>
    @endif
@endsection

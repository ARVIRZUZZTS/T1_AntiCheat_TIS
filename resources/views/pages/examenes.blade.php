{{--
    @file    examenes.blade.php
    @author  David E. Chavez T. <virzuzz12345@gmail.com>
    @updated 2026-11-28

    Vista compartida del listado de exámenes de docentes y auxiliares.

    @changelog
    - [David E. Chavez T.] Vista inicial de exámenes.
    - [Diego Tejerina] Ajustes de tabla para móviles.
    - [Valery D. Ortuno P] Cursos activos y reutilización para auxiliares.
    - [Alex Candia] Listado global y extracción del parcial.
--}}

@extends('layouts.app')

@section('title', 'Examenes')

@section('content')
    <div class="px-4 py-4 sm:px-6 sm:py-6 lg:px-8">
        @include('partials.examenes-lista', [
            'cursos' => $cursos,
            'cursoInicial' => $cursoInicial,
            'urlListaGlobal' => $urlListaGlobal ?? null,
            'urlListaCurso' => $urlListaCurso ?? null,
            'urlDetalle' => $urlDetalle ?? null,
        ])
    </div>
@endsection

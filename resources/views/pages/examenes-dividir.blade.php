{{--
    @file    examenes-dividir.blade.php
    @author  Alex Candia <alex.leonar.candia@gmail.com>
    @author  Valery D. Ortuno P <valerydariana98@gmail.com>
    Reutiliza el parcial de exámenes en modo de división por aulas.

    @changelog
    - [Diego Tejerina] Página de división con el parcial compartido.
--}}

@extends('layouts.app')

@section('title', 'Dividir examen')

@section('content')
    <div class="px-4 py-4 sm:px-6 sm:py-6 lg:px-8">
        @if ($cursos->isEmpty())
            <p class="rounded-base border border-default bg-neutral-primary-soft p-8 text-center text-sm text-body shadow-xs">
                No tienes cursos activos.
            </p>
        @else
            @include('partials.examenes-curso', [
                'cursos' => $cursos,
                'cursoInicial' => $cursoInicial,
                'ambientes' => $ambientes,
                'materiales' => $materiales,
                'normas' => $normas,
                'puedeCrearExamen' => true,
                'soloTab' => $soloTab,
            ])
        @endif
    </div>
@endsection

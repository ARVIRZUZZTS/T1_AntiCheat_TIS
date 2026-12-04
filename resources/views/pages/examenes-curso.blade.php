{{--
    @file    examenes-curso.blade.php
    @author  Valery D. Ortuno P <valerydariana98@gmail.com>
    @updated 2026-11-14

    Página de compatibilidad para consultar exámenes de un curso fijo.

    @changelog
    - [Valery D. Ortuno P] Vista inicial de exámenes por curso.
    - [Alex Candia] Formulario compartido y compatibilidad por curso.
--}}

@extends('layouts.app')

@section('title', $curso->nombre_curso)

@section('subtitle', 'Examenes del curso')

@section('content')
    <div class="px-4 py-4 sm:px-6 sm:py-6 lg:px-8">
        @include('partials.examenes-curso', [
            'curso' => $curso,
            'ambientes' => $ambientes,
            'materiales' => $materiales,
            'normas' => $normas,
            'puedeCrearExamen' => $puedeCrearExamen,
        ])
    </div>
@endsection

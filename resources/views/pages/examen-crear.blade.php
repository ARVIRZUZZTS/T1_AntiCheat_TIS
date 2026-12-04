{{--
    @file    examen-crear.blade.php
    @author  Valery D. Ortuno P <valerydariana98@gmail.com>
    @updated 2026-10-25

    Página de compatibilidad que reutiliza el formulario de creación de examen.

    @changelog
    - [Valery D. Ortuno P] Página inicial de alta.
    - [Alex Candia] Adaptación como página de compatibilidad.
--}}

@extends('layouts.app')

@section('title', 'Crear examen')

@section('subtitle', $curso->nombre_curso)

@section('content')
    <div class="px-4 py-4 sm:px-6 sm:py-6 lg:px-8">
        <div class="mx-auto w-full max-w-2xl rounded-base border border-default bg-neutral-primary-soft p-4 shadow-sm md:p-6">
            <x-ui.form-crear-examen
                :nombre-curso="$curso->nombre_curso"
                :ambientes="$ambientes"
                :materiales="$materiales"
                :normas="$normas"
                :curso-id="$curso->id_curso"
                :cancelar-url="route('examenes')"
            />
        </div>
    </div>
@endsection

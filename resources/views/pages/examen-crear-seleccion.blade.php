{{--
    @file    examen-crear-seleccion.blade.php
    @author  Valery D. Ortuno P <valerydariana98@gmail.com>
    @author  Alex Candia <alex.leonar.candia@gmail.com>
    Página de creación de examen con selector de curso dentro del formulario.

    @changelog
    - [Valery D. Ortuno P] Formulario reutilizable de examen.
    - [Diego Tejerina] Página independiente de creación.
    - [Alex Candia] Selector de curso integrado en el formulario.
--}}

@extends('layouts.app')

@section('title', 'Crear examen')

@section('content')
    <div class="px-4 py-4 sm:px-6 sm:py-6 lg:px-8">
        @if ($cursos->isEmpty())
            <p class="mx-auto max-w-2xl rounded-base border border-default bg-neutral-primary-soft p-8 text-center text-sm text-body shadow-xs">
                No tienes cursos activos para crear un examen.
            </p>
        @else
            <div class="mx-auto w-full max-w-2xl rounded-base border border-default bg-neutral-primary-soft p-4 shadow-xs md:p-6">
                <x-ui.form-crear-examen
                    :nombre-curso="$cursoSeleccionado?->nombre_curso ?? ''"
                    :cursos="$cursos->mapWithKeys(fn ($curso) => [$curso->id_curso => $curso->nombre_curso])->all()"
                    :ambientes="$ambientes"
                    :materiales="$materiales"
                    :normas="$normas"
                    :curso-id="$cursoSeleccionado?->id_curso"
                    :accion-url="route('cursos.examenes.store', ['curso' => '__CURSO__'])"
                    :cancelar-url="route('examenes')"
                />
            </div>
        @endif
    </div>
@endsection

{{--
    @file    curso-detalle.blade.php
    @author  OchoaCesar <cesareduardonick@gmail.com>
    @updated 2026-11-19

    Detalle del curso con resumen y secciones de estudiantes y habilitaciones.

    @changelog
    - [OchoaCesar] Vista inicial y conexión de estudiantes con Livewire.
    - [Alisson D. Alvarado] Buscador y modales iniciales.
    - [Alex Candia] Listado inicial de exámenes.
    - [Diego Tejerina] Encabezado y diseño adaptable.
    - [Valery D. Ortuno P] Organización del detalle y estado del curso.
--}}

@extends('layouts.app')

@section('title', $curso->nombre_curso)

@php
    $docenteNombre = trim(($curso->docente?->nombre_usuario ?? '') . ' ' . ($curso->docente?->apellido ?? ''));
    $subtituloHeader = collect([
        $docenteNombre !== '' ? 'Docente: ' . $docenteNombre : null,
        $curso->estado === 'EnCurso' ? 'En curso' : 'Archivado',
    ])->filter()->implode(' — ');
@endphp

{{-- El título y el subtítulo los pinta x-ui.page-header (ver
     layouts/app.blade.php); de acá solo sale el texto, para que no existan
     dos encabezados hechos a mano con el mismo dato. --}}
@section('subtitle', $subtituloHeader)

@section('content')
    {{-- El contenido (tarjetas de conteo + pestañas Estudiantes/Habilitaciones)
         vive en un parcial compartido con la página "Ver curso". --}}
    @include('partials.curso-contenido', ['curso' => $curso, 'conteos' => $conteos])
@endsection

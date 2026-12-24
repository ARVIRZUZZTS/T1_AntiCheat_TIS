{{--
    @file    central-riesgo.blade.php
    @author  David E. Chavez T. <virzuzz12345@gmail.com>
    @updated 2026-11-19

    Página de incidencias confirmadas, con listado y detalle en Livewire.

    @changelog
    - [David E. Chavez T., Alisson D. Alvarado] Vista y rediseño iniciales.
    - [Candy, T1] Acceso inicial al registro de incidencias.
    - [Valery D. Ortuno P] Integración de Livewire y título de la página.
    - [Diego Tejerina] Separación de la página de sospechosos.
--}}

@extends('layouts.app')

@section('title', 'Incidencias confirmadas')

@section('content')
    @livewire(\App\Livewire\CentralRiesgo\ListaEstudiantes::class, ['modo' => 'incidencias'])
@endsection

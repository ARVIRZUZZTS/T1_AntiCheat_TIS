{{--
    @file    central-riesgo-sospechosos.blade.php
    @author  Alisson D. Alvarado <alvaradoalissondalet@gmail.com>
    @author  Valery D. Ortuno P <valerydariana98@gmail.com>
    Página de incidencias pendientes, con el componente ListaEstudiantes.

    @changelog
    - [Alisson D. Alvarado] Revisión de sospechosos del docente.
    - [Diego Tejerina] Separación de la página de incidencias.
    - [Valery D. Ortuno P] Título de incidencias pendientes.
--}}

@extends('layouts.app')

@section('title', 'Incidencias pendientes')

@section('content')
    @livewire(\App\Livewire\CentralRiesgo\ListaEstudiantes::class, ['modo' => 'sospechosos'])
@endsection

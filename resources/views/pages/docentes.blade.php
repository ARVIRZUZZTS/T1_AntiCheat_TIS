{{--
    @file    docentes.blade.php
    @author  T1 - Tech One SRL
    @updated 2026-11-08
    Validación de registros docentes mediante el componente Livewire.

    @changelog
    - [T1] Vista inicial de docentes.
    - [Valery D. Ortuno P] Integración de solicitudes reales (HU 26).
--}}
@extends('layouts.app')

@section('title', 'Docentes')
@section('subtitle', 'Validacion de registros de docentes')

@section('content')
    @livewire(\App\Livewire\Docentes\ValidarRegistros::class)
@endsection

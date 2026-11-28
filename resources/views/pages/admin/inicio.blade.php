{{--
    @file    inicio.blade.php
    @author  T1 - Tech One SRL
    @created 2026-11-30
    @description
    Inicio del administrador: resumen con conteos y accesos directos a sus
    secciones (Usuarios, Roles y permisos, Bitácora, Backups).
--}}
@extends('layouts.app')

@section('title', 'Inicio')
@section('subtitle', 'Panel de administración')

@section('content')
    <div class="flex flex-col gap-6 px-4 py-4 sm:px-6 sm:py-6 lg:px-8">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.stat-card :value="$totalUsuarios" label="Docentes y auxiliares" tone="brand" />
            <x-ui.stat-card :value="$totalAcciones" label="Acciones en bitácora" tone="brand" />
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.card :href="route('admin.usuarios')" title="Usuarios">
                Crear, editar, habilitar o deshabilitar y eliminar docentes y auxiliares.
            </x-ui.card>
            <x-ui.card :href="route('admin.roles')" title="Roles y permisos">
                Ver qué puede hacer cada rol y qué vistas tiene (solo consulta).
            </x-ui.card>
            <x-ui.card :href="route('admin.bitacora')" title="Bitácora">
                Registro de acciones importantes, con búsqueda y filtros.
            </x-ui.card>
            <x-ui.card :href="route('admin.backups')" title="Backups">
                Crear respaldos de la base de datos y descargarlos.
            </x-ui.card>
        </div>
    </div>
@endsection

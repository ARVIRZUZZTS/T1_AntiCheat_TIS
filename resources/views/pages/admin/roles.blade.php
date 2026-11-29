{{--
    @file    roles.blade.php
    @author  T1 - Tech One SRL
    @created 2026-11-30
    @description
    Sección "Roles y permisos" del administrador (solo consulta): qué puede
    hacer cada rol y qué vistas tiene. Los permisos del sistema son por rol; no
    hay edición granular (decisión del encargo).
--}}
@extends('layouts.app')

@section('title', 'Roles y permisos')
@section('subtitle', 'Qué puede hacer cada rol (solo consulta)')

@php
    $roles = [
        [
            'nombre' => 'Administrador',
            'descripcion' => 'Gestiona el sistema. No ve las vistas de docente.',
            'vistas' => ['Inicio', 'Usuarios', 'Roles y permisos', 'Bitácora', 'Backups'],
            'permisos' => [
                'Crear, editar, habilitar/deshabilitar y eliminar docentes y auxiliares',
                'Restablecer contraseñas',
                'Consultar la bitácora de acciones',
                'Crear y descargar respaldos de la base de datos',
            ],
        ],
        [
            'nombre' => 'Docente',
            'descripcion' => 'Dueño de sus cursos y exámenes.',
            'vistas' => ['Cursos', 'Exámenes', 'Monitor en vivo', 'Reportes', 'Auxiliares', 'Invitaciones', 'Central de riesgos', 'Validar registros de docentes'],
            'permisos' => [
                'Crear y gestionar sus cursos, estudiantes y exámenes',
                'Crear, asignar y eliminar auxiliares',
                'Validar registros de nuevos docentes (en conjunto con otro docente)',
                'Monitorear ingresos y registrar incidencias',
            ],
        ],
        [
            'nombre' => 'Auxiliar coordinador',
            'descripcion' => 'Auxiliar con permisos extra que otorga un docente.',
            'vistas' => ['Cursos (ver)', 'Exámenes asignados', 'Monitor en vivo (según asignación)', 'Auxiliares (según permiso)'],
            'permisos' => [
                'Todo lo del auxiliar',
                'Crear auxiliares (si tiene el permiso de crear)',
                'Asignar auxiliares (si tiene el permiso de asignar)',
            ],
        ],
        [
            'nombre' => 'Auxiliar',
            'descripcion' => 'Apoya el monitoreo de los exámenes asignados.',
            'vistas' => ['Cursos (ver)', 'Exámenes asignados', 'Monitor en vivo (según asignación)'],
            'permisos' => [
                'Ver sus cursos y exámenes asignados',
                'Registrar ingresos y apoyar el monitoreo',
            ],
        ],
    ];
@endphp

@section('content')
    <div class="flex flex-col gap-4 px-4 py-4 sm:px-6 sm:py-6 lg:px-8">
        <x-ui.alert type="brand" title="Solo consulta">
            Los permisos del sistema se asignan por rol. Esta vista es informativa.
        </x-ui.alert>

        @foreach ($roles as $rol)
            <div class="bg-neutral-primary-soft border border-default rounded-base shadow-xs p-4">
                <h3 class="text-base font-semibold text-heading">{{ $rol['nombre'] }}</h3>
                <p class="mt-0.5 text-sm text-body">{{ $rol['descripcion'] }}</p>

                <div class="mt-3 grid gap-4 sm:grid-cols-2">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-muted">Puede</p>
                        <ul class="mt-1 list-disc ps-5 text-sm text-body space-y-0.5">
                            @foreach ($rol['permisos'] as $permiso)
                                <li>{{ $permiso }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-muted">Vistas</p>
                        <div class="mt-1 flex flex-wrap gap-1.5">
                            @foreach ($rol['vistas'] as $vista)
                                <x-ui.badge type="gray">{{ $vista }}</x-ui.badge>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection

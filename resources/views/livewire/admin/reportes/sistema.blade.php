{{--
    @file    sistema.blade.php
    @author  T1 - Tech One SRL
    @created 2026-11-30
    @description
    Reporte "Sistema" del administrador: métricas de funcionamiento (usuarios
    por rol y por estado, totales, últimos backups y actividad de la bitácora).
    Solo lectura. Lógica en App\Livewire\Admin\Reportes\Sistema.
--}}
@section('title', 'Reporte del sistema')
@section('subtitle', 'Funcionamiento general de la plataforma')

@php
    $etiquetaAccion = fn (string $a): string => match ($a) {
        'inicio_sesion' => 'Inicios de sesión',
        'usuario_creado' => 'Usuarios creados',
        'usuario_editado' => 'Usuarios editados',
        'usuario_habilitado' => 'Usuarios habilitados',
        'usuario_deshabilitado' => 'Usuarios deshabilitados',
        'usuario_eliminado' => 'Usuarios eliminados',
        'contrasena_restablecida' => 'Contraseñas restablecidas',
        'rol_cambiado' => 'Cambios de rol',
        'backup_creado' => 'Backups creados',
        'backup_descargado' => 'Backups descargados',
        default => ucfirst(str_replace('_', ' ', $a)),
    };
@endphp

<div class="flex flex-col gap-6 px-4 py-4 sm:px-6 sm:py-6 lg:px-8">
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.stat-card :value="$metricas['totalCursos']" label="Cursos" tone="brand" />
        <x-ui.stat-card :value="$metricas['totalExamenes']" label="Exámenes" tone="brand" />
        <x-ui.stat-card :value="$metricas['totalEstudiantes']" label="Estudiantes" tone="brand" />
        <x-ui.stat-card :value="$metricas['totalAccionesBitacora']" label="Acciones en bitácora" tone="brand" />
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        <div class="bg-neutral-primary-soft border border-default rounded-base shadow-xs p-4">
            <h3 class="text-sm font-semibold text-heading">Usuarios por rol</h3>
            <ul class="mt-2 text-sm text-body space-y-1">
                @forelse ($metricas['usuariosPorRol'] as $rol => $n)
                    <li class="flex justify-between"><span>{{ ucfirst($rol) }}</span><span class="font-medium text-heading">{{ $n }}</span></li>
                @empty
                    <li class="text-muted">Sin datos.</li>
                @endforelse
            </ul>
        </div>
        <div class="bg-neutral-primary-soft border border-default rounded-base shadow-xs p-4">
            <h3 class="text-sm font-semibold text-heading">Usuarios por estado</h3>
            <ul class="mt-2 text-sm text-body space-y-1">
                @forelse ($metricas['usuariosPorEstado'] as $estado => $n)
                    <li class="flex justify-between"><span>{{ ucfirst($estado) }}</span><span class="font-medium text-heading">{{ $n }}</span></li>
                @empty
                    <li class="text-muted">Sin datos.</li>
                @endforelse
            </ul>
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        <div class="bg-neutral-primary-soft border border-default rounded-base shadow-xs p-4">
            <h3 class="text-sm font-semibold text-heading">Actividad de la bitácora</h3>
            <ul class="mt-2 text-sm text-body space-y-1">
                @forelse ($metricas['accionesBitacora'] as $accion => $n)
                    <li class="flex justify-between"><span>{{ $etiquetaAccion($accion) }}</span><span class="font-medium text-heading">{{ $n }}</span></li>
                @empty
                    <li class="text-muted">Sin acciones registradas.</li>
                @endforelse
            </ul>
        </div>
        <div class="bg-neutral-primary-soft border border-default rounded-base shadow-xs p-4">
            <h3 class="text-sm font-semibold text-heading">Últimos backups</h3>
            <ul class="mt-2 text-sm text-body space-y-1">
                @forelse ($metricas['ultimosBackups'] as $b)
                    <li class="flex justify-between gap-3">
                        <span class="truncate">{{ $b['fecha'] ?? $b['archivo'] }}</span>
                        <span class="shrink-0 text-muted">{{ $b['tamanoLegible'] }} · {{ $b['autor'] }}</span>
                    </li>
                @empty
                    <li class="text-muted">Todavía no hay respaldos.</li>
                @endforelse
            </ul>
            <a href="{{ route('admin.backups') }}" class="mt-3 inline-block text-sm font-semibold text-fg-brand">Ir a Backups</a>
        </div>
    </div>
</div>

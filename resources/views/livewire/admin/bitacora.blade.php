{{--
    @file    bitacora.blade.php
    @author  T1 - Tech One SRL
    @created 2026-11-30

    @description
    Vista de la sección "Bitácora" del administrador: filtros (usuario, acción,
    rango de fechas) y tabla paginada de acciones registradas (fecha, usuario,
    acción, entidad, descripción, IP). Solo lectura. Lógica en
    App\Livewire\Admin\Bitacora y App\Services\Bitacora\ListarBitacoraService.
--}}
@section('title', 'Bitácora')
@section('subtitle', 'Registro de acciones del sistema')

@php
    $etiquetaAccion = fn (string $a): string => match ($a) {
        'inicio_sesion' => 'Inicio de sesión',
        'usuario_creado' => 'Usuario creado',
        'usuario_editado' => 'Usuario editado',
        'usuario_habilitado' => 'Usuario habilitado',
        'usuario_deshabilitado' => 'Usuario deshabilitado',
        'usuario_eliminado' => 'Usuario eliminado',
        'contrasena_restablecida' => 'Contraseña restablecida',
        'rol_cambiado' => 'Cambio de rol',
        'backup_creado' => 'Backup creado',
        'backup_descargado' => 'Backup descargado',
        'curso_eliminado' => 'Curso eliminado',
        'examen_eliminado' => 'Examen eliminado',
        'estudiante_central_riesgo' => 'Estudiante a central de riesgo',
        'incidencia_confirmada' => 'Incidencia confirmada',
        default => ucfirst(str_replace('_', ' ', $a)),
    };
@endphp

<div class="flex flex-col gap-4 px-4 py-4 sm:px-6 sm:py-6 lg:px-8">
    <div class="bg-neutral-primary-soft border border-default rounded-base shadow-xs p-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-5 lg:items-end">
        <x-ui.input name="bitacora-usuario" label="Usuario" placeholder="Nombre"
                    wire:model.live.debounce.400ms="usuario" />
        <x-ui.select name="bitacora-accion" label="Acción" placeholder="Todas"
                     wire:model.live="accion" :selected="$accion"
                     :options="collect($acciones)->mapWithKeys(fn ($a) => [$a => $etiquetaAccion($a)])->all()" />
        <x-ui.input name="bitacora-desde" type="date" label="Desde" wire:model.live="desde" />
        <x-ui.input name="bitacora-hasta" type="date" label="Hasta" wire:model.live="hasta" />
        <x-ui.button type="button" variant="secondary" wire:click="limpiar">Limpiar filtros</x-ui.button>
    </div>

    <x-ui.table compact :headers="['FECHA', 'USUARIO', 'ACCIÓN', 'ENTIDAD', 'DESCRIPCIÓN', 'IP']">
        <x-slot:body>
            @forelse ($registros as $r)
                <tr wire:key="bitacora-{{ $r->id_bitacora }}" @class(['bg-neutral-primary', 'border-b border-default' => ! $loop->last])>
                    <td class="px-4 py-2.5 text-body whitespace-nowrap">{{ $r->fecha_local?->format('d/m/Y H:i') }}</td>
                    <th scope="row" class="px-4 py-2.5 font-medium text-heading">{{ $r->actor_nombre ?? 'Sistema' }}</th>
                    <td class="px-4 py-2.5"><x-ui.badge type="gray">{{ $etiquetaAccion($r->accion) }}</x-ui.badge></td>
                    <td class="px-4 py-2.5 text-body">{{ $r->entidad ?? '—' }}{{ $r->entidad_id ? ' #'.$r->entidad_id : '' }}</td>
                    <td class="px-4 py-2.5 text-body">{{ $r->descripcion ?? '—' }}</td>
                    <td class="px-4 py-2.5 text-body whitespace-nowrap">{{ $r->ip ?? '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-4 py-8 text-center text-sm text-body">No hay acciones registradas con esos filtros.</td>
                </tr>
            @endforelse
        </x-slot:body>
    </x-ui.table>

    <div>{{ $registros->links() }}</div>
</div>

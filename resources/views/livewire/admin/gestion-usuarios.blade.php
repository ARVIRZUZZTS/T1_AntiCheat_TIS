{{--
    @file    gestion-usuarios.blade.php
    @author  T1 - Tech One SRL
    @created 2026-11-30
    @updated 2026-11-29

    @description
    Vista de la sección "Usuarios" del administrador: buscador y tabla de
    docentes y auxiliares (USUARIO | CORREO | ROL | ESTADO | ACCIONES) con las
    acciones habilitar/deshabilitar, eliminar (lógico) y restablecer contraseña.
    El usuario protegido aparece marcado y sin acciones. Lógica y permisos en
    App\Livewire\Admin\GestionUsuarios y los Services que invoca.

    @changelog
    - 2026-11-29  [Valery D. Ortuno P]  style: en mobile (debajo de `lg`)
      el buscador (con "Crear usuario") se queda fijo debajo del header al bajar
      (`barra-fija`).
--}}
@section('title', 'Usuarios')
@section('subtitle', 'Gestión de docentes y auxiliares')

<div class="flex flex-col gap-4 px-4 py-4 sm:px-6 sm:py-6 lg:px-8">
    @if ($mensaje !== '')
        <x-ui.alert type="success" title="Listo">{{ $mensaje }}</x-ui.alert>
    @endif
    @if ($error !== '')
        <x-ui.alert type="danger" title="Error">{{ $error }}</x-ui.alert>
    @endif

    <div class="barra-fija flex flex-wrap items-center justify-between gap-3 max-lg:-my-2 max-lg:bg-surface-page max-lg:py-2">
        <div class="flex-1 min-w-[12rem] bg-neutral-primary-soft border border-default rounded-base shadow-xs p-3">
            <x-ui.search-input name="busqueda-usuarios"
                placeholder="Buscar por nombre, usuario, correo o rol"
                :show-button="false" pill
                wire:model.live.debounce.350ms="busqueda" />
        </div>
        <x-ui.button :href="route('admin.usuarios.crear')">Crear usuario</x-ui.button>
    </div>

    <x-ui.table compact :headers="['USUARIO', 'CORREO', 'ROL', 'ESTADO', 'ACCIONES']">
        <x-slot:body>
            @forelse ($usuarios as $u)
                @php
                    $estadoBadge = match ($u['estado']) {
                        'habilitada' => 'status-habilitado',
                        'deshabilitada' => 'status-no-habilitado',
                        'eliminada' => 'danger',
                        'rechazada' => 'danger',
                        default => 'status-pendiente',
                    };
                @endphp
                <tr wire:key="usuario-{{ $u['id'] }}" @class(['bg-neutral-primary', 'border-b border-default' => ! $loop->last])>
                    <th scope="row" class="px-4 py-2.5 font-medium text-heading">
                        <span class="block wrap-break-word">{{ $u['nombre'] !== '' ? $u['nombre'] : $u['usuario'] }}</span>
                        <span class="mt-0.5 block text-xs text-body">{{ $u['usuario'] }}</span>
                        @if ($u['protegido'])
                            <span class="mt-1 inline-block"><x-ui.badge type="brand">Protegido</x-ui.badge></span>
                        @endif
                    </th>
                    <td class="px-4 py-2.5 text-body break-all">{{ $u['correo'] !== '' ? $u['correo'] : '—' }}</td>
                    <td class="px-4 py-2.5 text-body">
                        @foreach ($u['roles'] as $rol)
                            <span class="mr-1 inline-block"><x-ui.badge type="gray">{{ ucfirst($rol) }}</x-ui.badge></span>
                        @endforeach
                    </td>
                    <td class="px-4 py-2.5">
                        <x-ui.badge :type="$estadoBadge">{{ $estados[$u['estado']] ?? $u['estado'] }}</x-ui.badge>
                    </td>
                    <td class="px-4 py-2.5">
                        @if ($u['protegido'])
                            <span class="text-xs text-muted">Sin acciones</span>
                        @else
                            <div class="flex flex-wrap gap-2">
                                <x-ui.button size="sm" variant="secondary" wire:click="abrirEditar({{ $u['id'] }})">Editar</x-ui.button>
                                @if ($u['estado'] === 'habilitada')
                                    <x-ui.button size="sm" variant="secondary" wire:click="deshabilitar({{ $u['id'] }})">Deshabilitar</x-ui.button>
                                @else
                                    <x-ui.button size="sm" variant="success" wire:click="habilitar({{ $u['id'] }})">Habilitar</x-ui.button>
                                @endif
                                <x-ui.button size="sm" variant="tertiary" wire:click="restablecer({{ $u['id'] }})">Restablecer contraseña</x-ui.button>
                                @if ($u['estado'] !== 'eliminada')
                                    <x-ui.button size="sm" variant="danger" wire:click="confirmarEliminar({{ $u['id'] }})">Eliminar</x-ui.button>
                                @endif
                            </div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="px-4 py-8 text-center text-sm text-body">No se encontraron usuarios.</td>
                </tr>
            @endforelse
        </x-slot:body>
    </x-ui.table>

    @if ($totalPaginas > 1)
        <nav class="flex items-center justify-between gap-3" aria-label="Paginacion">
            <p class="text-sm text-body">Página {{ $pagina }} de {{ $totalPaginas }} · {{ $total }} usuarios</p>
            <div class="flex gap-2">
                <x-ui.button type="button" variant="secondary" wire:click="irAPagina({{ $pagina - 1 }})" :disabled="$pagina <= 1">Anterior</x-ui.button>
                <x-ui.button type="button" variant="secondary" wire:click="irAPagina({{ $pagina + 1 }})" :disabled="$pagina >= $totalPaginas">Siguiente</x-ui.button>
            </div>
        </nav>
    @endif

    {{-- Modal de confirmación de eliminación. --}}
    @if ($modalEliminar)
        <div role="dialog" aria-modal="true" wire:click.self="cerrarModales"
             class="overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 flex justify-center items-center w-full md:inset-0 h-full max-h-full bg-overlay-modal/50">
            <div class="relative p-4 w-full max-w-md">
                <div class="relative bg-neutral-primary-soft border border-default rounded-base shadow-sm p-4 md:p-6">
                    <h3 class="text-lg font-medium text-heading">Eliminar usuario</h3>
                    <p class="mt-2 text-sm text-body">
                        <span class="font-semibold">{{ $objetivoNombre }}</span> ya no podrá ingresar al sistema.
                        La acción es lógica y no borra su historial.
                    </p>
                    <div class="mt-4 flex justify-end gap-2">
                        <x-ui.button type="button" variant="secondary" wire:click="cerrarModales">Cancelar</x-ui.button>
                        <x-ui.button type="button" variant="danger" wire:click="eliminar">Eliminar</x-ui.button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal de edición de datos del usuario. --}}
    @if ($modalEditar)
        <div role="dialog" aria-modal="true" wire:click.self="cerrarModales"
             class="overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 flex justify-center items-center w-full md:inset-0 h-full max-h-full bg-overlay-modal/50">
            <div class="relative p-4 w-full max-w-md">
                <div class="relative bg-neutral-primary-soft border border-default rounded-base shadow-sm p-4 md:p-6 flex flex-col gap-3">
                    <h3 class="text-lg font-medium text-heading">Editar usuario</h3>
                    <x-ui.input name="editNombre" label="Nombre" wire:model="editNombre" :error="$erroresEdit['nombre'] ?? null" />
                    <x-ui.input name="editApellido" label="Apellido" wire:model="editApellido" :error="$erroresEdit['apellido'] ?? null" />
                    <x-ui.input name="editCorreo" type="email" label="Correo" wire:model="editCorreo" :error="$erroresEdit['correo'] ?? null" />
                    <div class="mt-2 flex justify-end gap-2">
                        <x-ui.button type="button" variant="secondary" wire:click="cerrarModales">Cancelar</x-ui.button>
                        <x-ui.button type="button" wire:click="guardarEdicion">Guardar</x-ui.button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal con la contraseña restablecida (se muestra una sola vez). --}}
    @if ($modalPassword)
        <div role="dialog" aria-modal="true" wire:click.self="cerrarModales"
             class="overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 flex justify-center items-center w-full md:inset-0 h-full max-h-full bg-overlay-modal/50">
            <div class="relative p-4 w-full max-w-md">
                <div class="relative bg-neutral-primary-soft border border-default rounded-base shadow-sm p-4 md:p-6">
                    <h3 class="text-lg font-medium text-heading">Contraseña restablecida</h3>
                    <p class="mt-2 text-sm text-body">Entrega esta contraseña a <span class="font-semibold">{{ $objetivoNombre }}</span>. Se muestra una sola vez.</p>
                    <p class="mt-3 select-all rounded-base border border-default bg-neutral-primary px-3 py-2 font-mono text-base text-heading">{{ $passwordGenerada }}</p>
                    <div class="mt-4 flex justify-end">
                        <x-ui.button type="button" wire:click="cerrarModales">Entendido</x-ui.button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

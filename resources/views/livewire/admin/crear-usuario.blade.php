{{--
    @file    crear-usuario.blade.php
    @author  T1 - Tech One SRL
    @created 2026-11-30
    @description
    Formulario de alta de usuario del administrador: docente o auxiliar. Lógica
    en App\Livewire\Admin\CrearUsuario y CrearUsuarioAdminService.
--}}
@section('title', 'Crear usuario')
@section('subtitle', 'Alta de docente o auxiliar')

<div class="flex flex-col gap-4 px-4 py-4 sm:px-6 sm:py-6 lg:px-8">
    @if ($error !== '')
        <x-ui.alert type="danger" title="Error">{{ $error }}</x-ui.alert>
    @endif

    <div class="max-w-xl bg-neutral-primary-soft border border-default rounded-base shadow-xs p-4 flex flex-col gap-4">
        <x-ui.select name="tipo" label="Tipo de usuario" wire:model.live="tipo" :selected="$tipo"
                     :options="['docente' => 'Docente', 'auxiliar' => 'Auxiliar']" />

        <x-ui.input name="nombre" label="Nombre" wire:model="nombre" :error="$errores['nombre'] ?? null" required />
        <x-ui.input name="apellido" label="Apellido" wire:model="apellido" :error="$errores['apellido'] ?? null" required />
        <x-ui.input name="correo" type="email" label="Correo" wire:model="correo" :error="$errores['correo'] ?? null" required />

        @if ($tipo === 'auxiliar')
            <x-ui.select name="tipoAuxiliar" label="Tipo de auxiliar" wire:model.live="tipoAuxiliar" :selected="$tipoAuxiliar"
                         :options="['UMSS' => 'UMSS (con código SIS)', 'externo' => 'Externo']" />
            @if ($tipoAuxiliar === 'UMSS')
                <x-ui.input name="codSis" label="Código SIS" wire:model="codSis" :error="$errores['codSis'] ?? null" />
            @endif
            <x-ui.input name="carnet" label="Carnet (opcional)" wire:model="carnet" :error="$errores['carnet'] ?? null" />
            <p class="text-xs text-muted">Las credenciales del auxiliar se envían a su correo.</p>
        @else
            <p class="text-xs text-muted">El docente se crea habilitado; su contraseña se muestra una sola vez al crear.</p>
        @endif

        <div class="flex justify-end gap-2">
            <x-ui.button type="button" variant="secondary" :href="route('admin.usuarios')">Volver</x-ui.button>
            <x-ui.button type="button" wire:click="crear" wire:loading.attr="disabled" wire:target="crear">Crear usuario</x-ui.button>
        </div>
    </div>

    @if ($modalExito)
        <div role="dialog" aria-modal="true" wire:click.self="cerrarModal"
             class="overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 flex justify-center items-center w-full md:inset-0 h-full max-h-full bg-overlay-modal/50">
            <div class="relative p-4 w-full max-w-md">
                <div class="relative bg-neutral-primary-soft border border-default rounded-base shadow-sm p-4 md:p-6">
                    <h3 class="text-lg font-medium text-heading">Usuario creado</h3>
                    <p class="mt-2 text-sm text-body">{{ $mensajeExito }}</p>
                    <p class="mt-3 text-sm text-body">Usuario: <span class="font-mono font-semibold text-heading">{{ $usuarioCreado }}</span></p>
                    @if ($passwordGenerada !== '')
                        <p class="mt-2 select-all rounded-base border border-default bg-neutral-primary px-3 py-2 font-mono text-base text-heading">{{ $passwordGenerada }}</p>
                    @endif
                    <div class="mt-4 flex justify-end">
                        <x-ui.button type="button" wire:click="cerrarModal">Entendido</x-ui.button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

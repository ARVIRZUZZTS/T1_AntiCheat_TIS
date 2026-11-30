@section('title', 'Cambiar contrasena')
@section('subtitle', 'Actualiza tu contrasena de acceso')
@section('back-route', route('inicio'))

<div class="px-4 py-6 sm:px-6 lg:px-8">
    <div class="mx-auto w-full max-w-md">
        <div class="bg-neutral-primary-soft border border-default rounded-base shadow-xs p-4 md:p-6">
            @if ($mensajeExito !== '')
                <x-ui.alert type="success" title="Listo" class="mb-4">{{ $mensajeExito }}</x-ui.alert>
            @endif

            <form wire:submit="guardar" class="space-y-4">
                <x-ui.input name="contrasenaActual" label="Contrasena actual" type="password"
                            wire:model="contrasenaActual" required autocomplete="current-password"
                            :error="$errors->first('contrasenaActual')" />

                <x-ui.input name="contrasena" label="Contrasena nueva" type="password"
                            wire:model="contrasena" required autocomplete="new-password"
                            helper="Al menos 8 caracteres."
                            :error="$errors->first('contrasena')" />

                <x-ui.input name="confirmarContrasena" label="Confirmar contrasena" type="password"
                            wire:model="confirmarContrasena" required autocomplete="new-password"
                            :error="$errors->first('confirmarContrasena')" />

                <div class="flex flex-col gap-3 border-t border-default pt-4 sm:flex-row sm:items-center">
                    <x-ui.button type="submit" variant="default" class="w-full justify-center sm:w-auto"
                                 wire:loading.attr="disabled" wire:target="guardar">
                        <span wire:loading.remove wire:target="guardar">Guardar contrasena</span>
                        <span wire:loading wire:target="guardar">Guardando…</span>
                    </x-ui.button>
                    <x-ui.button variant="secondary" :href="route('inicio')" class="w-full justify-center sm:w-auto">
                        Cancelar
                    </x-ui.button>
                </div>
            </form>
        </div>
    </div>
</div>
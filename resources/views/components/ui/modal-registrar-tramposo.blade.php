{{--
    @file    modal-registrar-tramposo.blade.php
    @author  David E. Chavez T. <virzuzz12345@gmail.com>
    @updated 2026-11-07
    @updated 2026-12-23

    Registro rápido de incidencias desde el monitor, con varios motivos.
    El motivo «Otro» requiere una descripción.

    @changelog
    - [David E. Chavez T.] Modal inicial de registro rápido.
    - [Valery D. Ortuno P] Campos compartidos y motivos múltiples.
    - 2026-12-23  [Valery D. Ortuno P]  style: cabecera y botones quedan fijos
      y solo el cuerpo se desplaza, asi en mobile los botones siempre
      estan a la vista.
--}}

@props([
    'contexto' => 'monitor',
    'comoAuxiliar' => false,
    'evidenciaSeleccionada' => null,
])

<div
    x-data="{
        show: false,
        nombre: '',
        sis: '',
        motivos: [],
        detalle: '',
        evidenciaNombre: '',
        ahora: '',
        abrir(datos) {
            datos = datos || {};
            this.nombre = datos.nombre || '';
            this.sis = datos.sis || '';
            this.motivos = [];
            this.detalle = '';
            this.evidenciaNombre = '';
            this.ahora = new Date().toLocaleString('es-BO', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit', hour12: false });
            this.show = true;
        },
        get completo() {
            return this.motivos.length > 0 && (! this.motivos.includes('otro') || this.detalle.trim() !== '');
        }
    }"
    x-show="show"
    x-cloak
    x-effect="document.documentElement.classList.toggle('modal-incidencia-abierto', show)"
    tabindex="-1"
    role="dialog"
    aria-modal="true"
    aria-labelledby="titulo-modal-tramposo"
    @abrir-modal-tramposo.window="abrir($event.detail)"
    @registrar-incidencia.window="abrir($event.detail)"
    @cerrar-modal-tramposo.window="show = false; $wire.$set('evidenciaIncidencia', null)"
    @click.self="show = false; $wire.$set('evidenciaIncidencia', null)"
    @keydown.escape.window="if (show) { show = false; $wire.$set('evidenciaIncidencia', null) }"
    class="overscroll-contain overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 flex justify-center items-center w-full md:inset-0 h-full max-h-full bg-overlay-modal/50"
>
    <div class="relative p-4 w-full max-w-md max-h-full">
        <div class="relative flex max-h-[calc(100dvh-2rem)] flex-col bg-neutral-primary-soft border border-default rounded-base shadow-sm p-4 md:p-6">
            {{-- Cabecera --}}
            <div class="shrink-0 flex items-start justify-between gap-3 border-b border-default pb-4 md:pb-5">
                {{-- Sin nombre ni SIS: la ficha del estudiante ya está en el cuerpo. --}}
                <h3 id="titulo-modal-tramposo" class="text-lg font-medium text-heading">Registrar incidencia</h3>
                <button
                    type="button"
                    @click="show = false; $wire.$set('evidenciaIncidencia', null)"
                    class="text-body bg-transparent hover:bg-neutral-tertiary hover:text-heading rounded-base text-sm w-9 h-9 ms-auto inline-flex justify-center items-center cursor-pointer"
                >
                    <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 17.94 6M18 18 6.06 6"/></svg>
                    <span class="sr-only">Cerrar modal</span>
                </button>
            </div>

            {{-- Solo el cuerpo se desplaza: cabecera y botones quedan a la vista. --}}
            <div class="min-h-0 flex-1 overflow-y-auto">
            {{-- Cuerpo --}}
            <div class="space-y-4 py-4">
                @include('partials.modales.ficha-estudiante', [
                    'nombre' => 'nombre',
                    'sis' => 'sis',
                    'avatar' => false,
                    'fondo' => $comoAuxiliar ? 'revision' : 'riesgo',
                ])

                @include('partials.modales.campos-incidencia', [
                    'contexto' => $contexto,
                    'comoAuxiliar' => $comoAuxiliar,
                    'prefijo' => 'tramposo',
                    'evidenciaSeleccionada' => $evidenciaSeleccionada,
                ])
            </div>

            </div>
            {{-- Pie --}}
            <div class="shrink-0 border-t border-default pt-4 space-y-[2vh]">
                <button
                    type="button"
                    wire:loading.attr="disabled"
                    wire:target="evidenciaIncidencia"
                    :disabled="! completo"
                    :class="completo ? 'text-white bg-danger border-transparent hover:bg-danger-strong cursor-pointer' : 'text-fg-disabled bg-disabled border-default-medium cursor-not-allowed'"
                    class="w-full inline-flex items-center justify-center box-border border focus:ring-4 focus:ring-danger-medium shadow-xs font-medium leading-5 rounded-base focus:outline-none px-4 py-2.5 text-sm"
                    @click="$dispatch('registrar-tramposo', { sis: sis, motivos: motivos, detalle: detalle }); show = false"
                >Registrar incidencia</button>
                <x-ui.button-cancelar class="w-full" @click="show = false; $wire.$set('evidenciaIncidencia', null)">Cancelar</x-ui.button-cancelar>
            </div>
        </div>
    </div>
</div>

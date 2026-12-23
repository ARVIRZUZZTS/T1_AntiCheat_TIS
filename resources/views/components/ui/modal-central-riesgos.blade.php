{{--
    @file    modal-central-riesgos.blade.php
    @author  David E. Chavez T. <virzuzz12345@gmail.com>
    Modal de central de riesgos con opciones de ingreso o rechazo.

    @changelog
    - [David E. Chavez T.] Modal inicial de central de riesgos.
    - 2026-12-23  [Valery D. Ortuno P]  style: cabecera y botones quedan fijos
      y solo el cuerpo se desplaza, asi en mobile los botones siempre
      estan a la vista.
--}}

@props([])

<div
    x-data="{
        show: false,
        nombre: '',
        sis: '',
        materia: '',
        aula: '',
        registrado: '',
        materiaOrigen: '',
        estadoOrigen: '',
        motivoRegistrado: '',
        evidenciaUrl: '',
        abrir(datos) {
            datos = datos || {};
            this.nombre = datos.nombre || '';
            this.sis = datos.sis || '';
            this.materia = datos.materia || '';
            this.aula = datos.aula || '';
            this.registrado = datos.registrado || '';
            this.materiaOrigen = datos.materiaOrigen || '';
            this.estadoOrigen = datos.estadoOrigen || '';
            this.motivoRegistrado = datos.motivoRegistrado || '';
            this.evidenciaUrl = datos.evidenciaUrl || '';
            this.show = true;
        }
    }"
    x-show="show"
    x-cloak
    tabindex="-1"
    role="dialog"
    aria-modal="true"
    aria-labelledby="titulo-modal-central-riesgos"
    @abrir-modal-central-riesgos.window="abrir($event.detail)"
    @cerrar-modal-central-riesgos.window="show = false"
    @click.self="show = false"
    @keydown.escape.window="show = false"
    class="overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 flex justify-center items-center w-full md:inset-0 h-full max-h-full bg-overlay-modal/50"
>
    <div class="relative p-4 w-full max-w-md max-h-full">
        <div class="relative flex max-h-[calc(100dvh-2rem)] flex-col bg-neutral-primary-soft border border-default rounded-base shadow-sm p-4 md:p-6">
            {{-- Cabecera --}}
            <div class="shrink-0 flex items-start justify-between gap-3 border-b border-default pb-4 md:pb-5">
                <div>
                    <h3 id="titulo-modal-central-riesgos" class="text-lg font-medium text-heading">Registro de Ingreso</h3>
                    <p class="text-sm text-muted"><span x-text="materia"></span> · aula <span x-text="aula"></span></p>
                </div>
                <button
                    type="button"
                    @click="show = false"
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
                @include('partials.modales.banner-estado', [
                    'variante' => 'central-riesgos',
                    'titulo' => 'En central de riesgos',
                    'subtitulo' => 'Bloqueo institucional vigente',
                ])

                @include('partials.modales.ficha-estudiante', [
                    'nombre' => 'nombre',
                    'sis' => 'sis',
                    'tone' => 'riesgo',
                ])

                @include('partials.modales.filas-detalle', [
                    'filas' => [
                        ['label' => 'Registrado', 'valor' => 'registrado'],
                        ['label' => 'Materia origen', 'valor' => 'materiaOrigen'],
                        ['label' => 'Estado', 'valor' => 'estadoOrigen'],
                    ],
                ])

                <div class="rounded-base border border-danger-subtle bg-danger-soft p-4">
                    <p class="text-sm font-semibold text-fg-danger-strong">Motivo registrado</p>
                    <p class="mt-1 text-sm text-fg-danger" x-text="motivoRegistrado"></p>
                </div>
                <div>
                    <p class="mb-2 text-sm font-semibold text-heading">Evidencia adjunta</p>
                    <template x-if="evidenciaUrl">
                        <a :href="evidenciaUrl" target="_blank" rel="noopener noreferrer" aria-label="Abrir evidencia de la incidencia">
                            <img :src="evidenciaUrl" alt="Evidencia fotografica de la incidencia" class="h-auto max-w-full max-h-72 w-full rounded-lg border border-default object-contain">
                        </a>
                    </template>
                    <p x-show="! evidenciaUrl" class="text-sm text-body">Sin evidencia adjunta</p>
                </div>
            </div>

            </div>
            {{-- Pie --}}
            <div class="shrink-0 border-t border-default pt-4 space-y-[2vh]">
                <x-ui.button
                    variant="default"
                    class="w-full"
                    @click="$dispatch('permitir-ingreso', { sis: sis }); show = false"
                >Permitir ingreso a este examen</x-ui.button>
                <div class="flex gap-[2vh]">
                    <x-ui.button-cancelar class="flex-1" @click="show = false">Cancelar</x-ui.button-cancelar>
                    <x-ui.button
                        variant="danger"
                        class="flex-1"
                        @click="$dispatch('rechazar-ingreso', { sis: sis }); show = false"
                    >Rechazar</x-ui.button>
                </div>
            </div>
        </div>
    </div>
</div>

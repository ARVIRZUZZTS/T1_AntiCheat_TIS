{{--
    @file    modal-estudiante-ingresado.blade.php
    @author  David E. Chavez T. <virzuzz12345@gmail.com>
    Modal de ingreso registrado que permite abrir el registro de incidencias.

    @changelog
    - [David E. Chavez T.] Modal inicial de estudiante ingresado.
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
        habilitacion: '',
        horaRegistro: '',
        materialPermitido: '',
        registrador: '',
        abrir(datos) {
            datos = datos || {};
            this.nombre = datos.nombre || '';
            this.sis = datos.sis || '';
            this.materia = datos.materia || '';
            this.aula = datos.aula || '';
            this.habilitacion = datos.habilitacion || 'Habilitada';
            this.horaRegistro = datos.horaRegistro || '';
            this.materialPermitido = datos.materialPermitido || '';
            this.registrador = datos.registrador || '';
            this.show = true;
        }
    }"
    x-show="show"
    x-cloak
    tabindex="-1"
    role="dialog"
    aria-modal="true"
    aria-labelledby="titulo-modal-ingresado"
    @abrir-modal-ingresado.window="abrir($event.detail)"
    @cerrar-modal-ingresado.window="show = false"
    @click.self="show = false"
    @keydown.escape.window="show = false"
    class="overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 flex justify-center items-center w-full md:inset-0 h-full max-h-full bg-overlay-modal/50"
>
    <div class="relative p-4 w-full max-w-md max-h-full">
        <div class="relative flex max-h-[calc(100dvh-2rem)] flex-col bg-neutral-primary-soft border border-default rounded-base shadow-sm p-4 md:p-6">
            {{-- Cabecera --}}
            <div class="shrink-0 flex items-start justify-between gap-3 border-b border-default pb-4 md:pb-5">
                <div>
                    <h3 id="titulo-modal-ingresado" class="text-lg font-medium text-heading">Estudiante Ingresado</h3>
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
                    'variante' => 'ingresado',
                    'titulo' => 'Estudiante Ingresado',
                    'subtitulo' => 'Estudiante ingreso a dar Examen',
                ])

                @include('partials.modales.ficha-estudiante', [
                    'nombre' => 'nombre',
                    'sis' => 'sis',
                    'tone' => 'brand',
                ])

                @include('partials.modales.filas-detalle', [
                    'filas' => [
                        ['label' => 'Habilitación', 'valor' => 'habilitacion'],
                        ['label' => 'Aula asignada', 'valor' => 'aula'],
                        ['label' => 'Hora de registro', 'valor' => 'horaRegistro'],
                        ['label' => 'Material permitido', 'valor' => 'materialPermitido'],
                        ['label' => 'Registrador', 'valor' => 'registrador'],
                    ],
                ])
            </div>

            </div>
            {{-- Pie --}}
            <div class="shrink-0 border-t border-default pt-4 space-y-[2vh]">
                <x-ui.button
                    variant="danger"
                    class="w-full"
                    @click="$dispatch('registrar-incidencia', { nombre: nombre, sis: sis, materia: materia, aula: aula }); show = false"
                >Registrar incidencia</x-ui.button>
                <x-ui.button-cancelar class="w-full" @click="show = false">Cancelar</x-ui.button-cancelar>
            </div>
        </div>
    </div>
</div>

{{--
    @file    modal-registro-ingreso.blade.php
    @author  David E. Chavez T. <virzuzz12345@gmail.com>
    @created 2026-09-29
    @updated 2026-10-10

    @description
    Componente UI Blade reutilizable para el modal de registro de ingreso de
    un estudiante a un examen (M1). Muestra el banner de habilitación, la
    ficha del estudiante y sus datos, y los botones Confirmar / Cancelar /
    Rechazar. Se abre con el evento 'abrir-modal-ingreso' recibiendo un
    objeto con los datos del estudiante. Sigue el patrón Alpine de los otros
    modales del sistema.

    @changelog
    - 2026-09-29  [David E. Chavez T.]  feat: creación inicial del componente.
    - 2026-10-10  [David E. Chavez T.]  refactor: se reemplaza el input de
      hora manual por banner de estado + ficha + filas de detalle, siguiendo
      el diseño de plan_modales.md (sección 4).

    @see  resources/views/pages/monitoreo.blade.php
    @see  resources/views/partials/modales/banner-estado.blade.php
--}}

@props([])

<div
    x-data="{
        show: false,
        nombre: '',
        sis: '',
        materia: '',
        examen: '',
        aula: '',
        habilitacion: '',
        aulaActual: '',
        aulaRegistrada: '',
        ambientes: [],
        ambienteSeleccionado: '',
        horaRegistro: '',
        materialPermitido: '',
        abrir(datos) {
            datos = datos || {};
            this.nombre = datos.nombre || '';
            this.sis = datos.sis || '';
            this.materia = datos.materia || '';
            this.examen = datos.examen || '';
            this.aula = datos.aula || '';
            this.habilitacion = datos.habilitacion || 'Habilitada';
            this.aulaActual = datos.aulaActual || datos.aula || '';
            this.aulaRegistrada = datos.aulaRegistrada || '';
            this.ambientes = datos.ambientes || [];
            this.ambienteSeleccionado = this.ambientes.length ? String(this.ambientes[0].id) : '';
            this.horaRegistro = datos.horaRegistro || '';
            this.materialPermitido = datos.materialPermitido || '';
            this.show = true;
        }
    }"
    x-show="show"
    x-cloak
    tabindex="-1"
    role="dialog"
    aria-modal="true"
    aria-labelledby="titulo-modal-ingreso"
    @abrir-modal-ingreso.window="abrir($event.detail)"
    @cerrar-modal-ingreso.window="show = false"
    @click.self="show = false"
    @keydown.escape.window="show = false"
    class="overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 flex justify-center items-center w-full md:inset-0 h-full max-h-full bg-overlay-modal/50"
>
    <div class="relative p-4 w-full max-w-md max-h-full">
        <div class="relative bg-neutral-primary-soft border border-default rounded-base shadow-sm p-4 md:p-6">
            {{-- Cabecera --}}
            <div class="flex items-start justify-between gap-3 border-b border-default pb-4 md:pb-5">
                <div>
                    <h3 id="titulo-modal-ingreso" class="text-lg font-medium text-heading">Registro de Ingreso</h3>
                    <p class="text-sm font-medium text-body" x-text="examen"></p>
                    <p class="text-sm text-muted"><span x-text="materia"></span> · <span x-text="aula"></span></p>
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

            {{-- Cuerpo --}}
            <div class="space-y-4 py-4">
                <div class="rounded-base border-l-4 p-5 text-center md:p-6" :class="habilitacion === 'Habilitada' ? 'bg-status-habilitado-bg border-brand' : 'bg-status-no-habilitado-bg border-danger'">
                    <p class="text-xl font-bold" :class="habilitacion === 'Habilitada' ? 'text-fg-brand' : 'text-fg-danger-strong'" x-text="habilitacion === 'Habilitada' ? 'Habilitado' : 'Deshabilitado'"></p>
                </div>

                @include('partials.modales.ficha-estudiante', [
                    'nombre' => 'nombre',
                    'sis' => 'sis',
                    'tone' => 'brand',
                    'avatar' => false,
                ])

                @include('partials.modales.filas-detalle', [
                    'filas' => [
                        ['label' => 'Habilitación', 'valor' => 'habilitacion'],
                        ['label' => 'Aula asignada', 'valor' => 'aula'],
                        ['label' => 'Aula registrada', 'valor' => 'aulaRegistrada', 'show' => "aulaRegistrada !== '—'"],
                        ['label' => 'Aula actual', 'valor' => 'aulaActual'],
                        ['label' => 'Hora de registro', 'valor' => 'horaRegistro'],
                        ['label' => 'Material permitido', 'valor' => 'materialPermitido'],
                    ],
                ])
            </div>

            {{-- Selector de aula (solo si hay mas de un ambiente) --}}
            <template x-if="ambientes.length > 1">
                <div class="space-y-2">
                    <label class="block text-sm font-medium text-heading">Aula de ingreso</label>
                    <select x-model="ambienteSeleccionado" class="block w-full rounded-base border border-default bg-neutral-secondary-medium p-2.5 text-sm text-heading">
                        <template x-for="ambiente in ambientes" :key="ambiente.id">
                            <option :value="String(ambiente.id)" x-text="ambiente.nombre"></option>
                        </template>
                    </select>
                </div>
            </template>

            {{-- Pie --}}
            <div class="border-t border-default pt-4 space-y-[2vh]">
                <x-ui.button
                    variant="default"
                    class="w-full"
                    @click="$dispatch('confirmar-ingreso', { sis: sis, hora: horaRegistro, ambiente: ambienteSeleccionado }); show = false"
                >Confirmar ingreso</x-ui.button>
                <div class="flex gap-[2vh]">
                    <x-ui.button-cancelar class="flex-1" @click="show = false">Cancelar</x-ui.button-cancelar>
                    <x-ui.button
                        variant="danger"
                        class="flex-1"
                        @click="$dispatch('abrir-modal-rechazo', { sis: sis, nombre: nombre }); show = false"
                    >Rechazar</x-ui.button>
                </div>
            </div>
        </div>
    </div>
</div>

{{--
    @file    modal-registro-ingreso.blade.php
    @author  David E. Chavez T. <virzuzz12345@gmail.com>
    @updated 2026-10-10
    @updated 2026-12-08
    @updated 2026-12-23

    Modal de registro de ingreso; recibe los datos mediante `abrir-modal-ingreso`.

    @changelog
    - [David E. Chavez T.] Modal de ingreso con estado y datos del estudiante.
    - 2026-12-08  [Valery D. Ortuno P]  fix: el selector "Aula de ingreso"
      muestra el aula que se eligio antes (antes volvia a la primera) y la
      recuerda al recargar; en mobile la flecha ya no tapa el texto.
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
        examen: '',
        aula: '',
        habilitacion: '',
        aulaActual: '',
        aulaRegistrada: '',
        ambientes: [],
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

            const idsAmbientes = this.ambientes.map((ambiente) => String(ambiente.id));
            if (! $store.aulaIngreso) {
                Alpine.store('aulaIngreso', { id: idsAmbientes[0] || '' });
            } else if (! idsAmbientes.includes(String($store.aulaIngreso.id))) {
                $store.aulaIngreso.id = idsAmbientes[0] || '';
            }

            this.horaRegistro = datos.horaRegistro || new Date().toTimeString().slice(0, 8);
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
        <div class="relative flex max-h-[calc(100dvh-2rem)] flex-col bg-neutral-primary-soft border border-default rounded-base shadow-sm p-4 md:p-6">
            {{-- Cabecera --}}
            <div class="shrink-0 flex items-start justify-between gap-3 border-b border-default pb-4 md:pb-5">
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

            {{-- Solo el cuerpo se desplaza: cabecera y botones quedan a la vista. --}}
            <div class="min-h-0 flex-1 overflow-y-auto">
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
                    {{-- pe-10: deja lugar a la flecha para que no tape el texto en mobile.
                         :selected marca la opcion guardada (con x-for, x-model sola
                         mostraba la primera). El aula elegida se recuerda tambien
                         al recargar la pagina. --}}
                    <select x-model="$store.aulaIngreso.id"
                            @change="try { localStorage.setItem('aulaIngreso', $store.aulaIngreso.id) } catch (e) {}"
                            class="block w-full truncate rounded-base border border-default bg-neutral-secondary-medium py-2.5 ps-3 pe-10 text-sm text-heading">
                        <template x-for="ambiente in ambientes" :key="ambiente.id">
                            <option :value="String(ambiente.id)" :selected="String(ambiente.id) === String($store.aulaIngreso.id)" x-text="ambiente.nombre"></option>
                        </template>
                    </select>
                </div>
            </template>

            </div>
            {{-- Pie --}}
            <div class="shrink-0 border-t border-default pt-4 space-y-[2vh]">
                <x-ui.button
                    variant="default"
                    class="w-full"
                    @click="$dispatch('confirmar-ingreso', { sis: sis, hora: horaRegistro, ambiente: $store.aulaIngreso ? $store.aulaIngreso.id : '' }); show = false"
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

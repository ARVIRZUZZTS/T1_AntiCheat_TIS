{{--
    @file    modal-registrar-no-inscrito.blade.php
    @author  Valery D. Ortuno P <valerydariana98@gmail.com>
    @updated 2026-11-07
    @updated 2026-12-23

    Registro de incidencias de estudiantes no inscritos (HU 5).
    Consulta el SIS mediante eventos y admite varios motivos.

    @changelog
    - [Valery D. Ortuno P] Registro de no inscritos y motivos múltiples.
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
        sis: '',
        consultado: false,
        existe: false,
        verificado: true,
        nombre: '',
        apellido: '',
        sugerido: { nombre: '', apellido: '' },
        motivos: [],
        detalle: '',
        evidenciaNombre: '',
        ahora: '',
        temporizador: null,
        abrir(datos) {
            const estudiante = (datos && datos.estudiante) || {};
            this.sugerido = (datos && datos.sugerido) || { nombre: '', apellido: '' };
            this.existe = false;
            this.nombre = '';
            this.apellido = '';
            this.motivos = [];
            this.detalle = '';
            this.evidenciaNombre = '';
            this.ahora = new Date().toLocaleString('es-BO', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit', hour12: false });
            this.recibir(estudiante);
            this.show = true;
        },
        // Respuesta del servidor para el SIS consultado. Si ya se cambió el
        // SIS mientras llegaba, se descarta.
        recibir(estudiante) {
            if ((estudiante.sis || '') !== this.sis && this.show) {
                return;
            }
            this.sis = estudiante.sis || '';
            this.consultado = this.sisValido;
            this.verificado = estudiante.verificado !== false;
            if (estudiante.existe) {
                this.existe = true;
                this.nombre = estudiante.nombre || '';
                this.apellido = estudiante.apellido || '';
            } else {
                this.olvidarExistente();
            }
        },
        // Al dejar de mostrar a un estudiante existente, los campos vuelven a
        // lo buscado; si ya se estaban llenando a mano, se respetan.
        olvidarExistente() {
            if (this.existe || (this.nombre === '' && this.apellido === '')) {
                this.nombre = this.sugerido.nombre || '';
                this.apellido = this.sugerido.apellido || '';
            }
            this.existe = false;
        },
        // Solo dígitos, hasta 9; con los 9 se pregunta si existe.
        escribirSis(valor) {
            this.sis = valor.replace(/\D/g, '').slice(0, 9);
            this.consultado = false;
            this.olvidarExistente();
            clearTimeout(this.temporizador);
            if (this.sisValido) {
                this.temporizador = setTimeout(() => this.$dispatch('consultar-no-inscrito', { sis: this.sis }), 350);
            }
        },
        get sisValido() {
            return /^\d{9}$/.test(this.sis);
        },
        get completo() {
            const estudianteListo = this.consultado && (this.existe || (this.nombre.trim() !== '' && this.apellido.trim() !== ''));
            return estudianteListo && this.motivos.length > 0 && (! this.motivos.includes('otro') || this.detalle.trim() !== '');
        },
        registrar() {
            this.$dispatch('registrar-no-inscrito', {
                sis: this.sis,
                motivos: this.motivos,
                detalle: this.detalle,
                nombre: this.existe ? null : this.nombre,
                apellido: this.existe ? null : this.apellido,
            });
            this.show = false;
        }
    }"
    x-show="show"
    x-cloak
    x-effect="document.documentElement.classList.toggle('modal-incidencia-abierto', show)"
    tabindex="-1"
    role="dialog"
    aria-modal="true"
    aria-labelledby="titulo-modal-no-inscrito"
    @abrir-modal-no-inscrito.window="abrir($event.detail)"
    @estudiante-no-inscrito-consultado.window="recibir($event.detail.estudiante || {})"
    @click.self="show = false; $wire.$set('evidenciaIncidencia', null)"
    @keydown.escape.window="if (show) { show = false; $wire.$set('evidenciaIncidencia', null) }"
    class="overscroll-contain overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 flex justify-center items-center w-full md:inset-0 h-full max-h-full bg-overlay-modal/50"
>
    <div class="relative p-4 w-full max-w-md max-h-full">
        <div class="relative flex max-h-[calc(100dvh-2rem)] flex-col bg-neutral-primary-soft border border-default rounded-base shadow-sm p-4 md:p-6">
            {{-- Cabecera: misma que el registro rápido. --}}
            <div class="shrink-0 flex items-start justify-between gap-3 border-b border-default pb-4 md:pb-5">
                <div>
                    <h3 id="titulo-modal-no-inscrito" class="text-lg font-medium text-heading">Registrar incidencia</h3>
                    {{-- El estudiante ya se ve en el cuerpo; acá solo se avisa
                         cuando no existe y quedará como no verificado. --}}
                    <p x-show="consultado && ! existe" class="text-sm text-muted">Estudiante no verificado</p>
                </div>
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
                <div>
                    <label for="no-inscrito-sis" class="mb-2 block text-sm font-medium text-heading">Codigo SIS <span class="text-fg-danger-strong" aria-hidden="true">*</span></label>
                    <input
                        type="text"
                        id="no-inscrito-sis"
                        inputmode="numeric"
                        maxlength="9"
                        placeholder="Ingrese el codigo SIS"
                        :value="sis"
                        @input="escribirSis($event.target.value); $event.target.value = sis"
                        class="block w-full rounded-base border border-default-medium bg-neutral-secondary-medium p-3 text-sm text-heading shadow-xs placeholder:text-body focus:border-brand focus:ring-brand"
                    >
                    <p x-show="sis !== '' && ! sisValido" class="mt-1 text-xs text-muted">El codigo SIS tiene 9 digitos.</p>
                </div>

                {{-- Existe en la base: sus datos precargados, como en el registro rápido. --}}
                <template x-if="consultado && existe">
                    <div>
                        @include('partials.modales.ficha-estudiante', [
                            'nombre' => "(nombre + ' ' + apellido)",
                            'sis' => 'sis',
                            'avatar' => false,
                            'fondo' => $comoAuxiliar ? 'revision' : 'riesgo',
                        ])
                    </div>
                </template>

                {{-- No existe: se piden sus datos y queda como no verificado. --}}
                <template x-if="! existe">
                    <div class="space-y-4">
                        <div>
                            <label for="no-inscrito-nombre" class="mb-2 block text-sm font-medium text-heading">Nombres <span class="text-fg-danger-strong" aria-hidden="true">*</span></label>
                            <input type="text" id="no-inscrito-nombre" maxlength="50" placeholder="Ingrese los nombres" x-model="nombre"
                                   class="block w-full rounded-base border border-default-medium bg-neutral-secondary-medium p-3 text-sm text-heading shadow-xs placeholder:text-body focus:border-brand focus:ring-brand">
                        </div>
                        <div>
                            <label for="no-inscrito-apellido" class="mb-2 block text-sm font-medium text-heading">Apellidos <span class="text-fg-danger-strong" aria-hidden="true">*</span></label>
                            <input type="text" id="no-inscrito-apellido" maxlength="50" placeholder="Ingrese los apellidos" x-model="apellido"
                                   class="block w-full rounded-base border border-default-medium bg-neutral-secondary-medium p-3 text-sm text-heading shadow-xs placeholder:text-body focus:border-brand focus:ring-brand">
                        </div>
                        <p class="text-xs text-muted">Se guardara como estudiante no verificado.</p>
                    </div>
                </template>

                @include('partials.modales.campos-incidencia', [
                    'contexto' => $contexto,
                    'comoAuxiliar' => $comoAuxiliar,
                    'prefijo' => 'no-inscrito',
                    'evidenciaSeleccionada' => $evidenciaSeleccionada,
                ])
            </div>

            </div>
            {{-- Pie: mismo que el registro rápido. --}}
            <div class="shrink-0 border-t border-default pt-4 space-y-[2vh]">
                <button
                    type="button"
                wire:loading.attr="disabled"
                wire:target="evidenciaIncidencia"
                    :disabled="! completo"
                    :class="completo ? 'text-white bg-danger border-transparent hover:bg-danger-strong cursor-pointer' : 'text-fg-disabled bg-disabled border-default-medium cursor-not-allowed'"
                    class="w-full inline-flex items-center justify-center box-border border focus:ring-4 focus:ring-danger-medium shadow-xs font-medium leading-5 rounded-base focus:outline-none px-4 py-2.5 text-sm"
                    @click="registrar()"
                >Registrar incidencia</button>
                <x-ui.button-cancelar class="w-full" @click="show = false; $wire.$set('evidenciaIncidencia', null)">Cancelar</x-ui.button-cancelar>
            </div>
        </div>
    </div>
</div>

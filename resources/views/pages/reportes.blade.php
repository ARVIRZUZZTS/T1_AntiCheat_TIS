{{--
    @file    reportes.blade.php
    @author  Alex Candia <alex.leonar.candia@gmail.com>
    @updated 2026-11-27

    Estado y selectores compartidos de los reportes por curso y examen.
    Los parciales reciben los cambios mediante `reporte-seleccion-actualizada`.
    El selector de examen permite actualizar sus opciones con Alpine.

    @changelog
    - [David E. Chavez T.] Vista inicial de reportes.
    - [Alex Candia] Selectores, reportes y extracción de parciales.
    - [Valery D. Ortuno P] Estilo uniforme de pestañas.
--}}

@extends('layouts.app')

@section('title', $titulo ?? 'Reportes')

@section('content')
    @php
        $soloTab = $soloTab ?? null;
        $tabInicial = $soloTab ?? 'asistencia';
    @endphp

    <div
        {{-- OJO: este atributo va entre comillas dobles, así que dentro no puede
             aparecer ni una sola comilla doble, ni en código ni en comentarios.
             Para valores se usa @js() y para comentar, comillas simples. --}}
        x-data="{
            materiaId: '',
            examenId: '',
            tab: @js($tabInicial),
            materias: @js($opcionesMaterias),
            examenesPorCurso: @js($examenesPorCurso),

            // Exámenes de la materia elegida. Si no hay materia o no hay
            // exámenes para esa materia, la lista queda vacía.
            get examenesVisibles() {
                return this.examenesPorCurso[this.materiaId] || [];
            },

            get materiaSeleccionada() {
                return this.materias[this.materiaId] || '';
            },

            get examenSeleccionado() {
                const id = String(this.examenId);

                return this.examenesVisibles.find(examen => String(examen.id) === id) || null;
            },

            get tipoExamenSeleccionado() {
                return this.examenSeleccionado ? this.examenSeleccionado.tipo : '';
            },

            get fechaExamenSeleccionada() {
                return this.examenSeleccionado ? this.examenSeleccionado.fecha_formateada : '';
            },

            actualizarReportes() {
                this.$dispatch('reporte-seleccion-actualizada', {
                    idCurso: this.materiaId,
                    idExamen: this.examenId,
                    nombreMateria: this.materiaSeleccionada,
                    tipoExamen: this.tipoExamenSeleccionado,
                    fechaExamen: this.fechaExamenSeleccionada
                });
            },

            init() {
                this.$watch('materiaId', () => {
                    if (this.examenId !== '') {
                        this.examenId = '';
                        return;
                    }

                    this.actualizarReportes();
                });
                this.$watch('examenId', () => this.actualizarReportes());
            }
        }"
        class="pb-6"
    >
        {{-- Selectores: 1 columna en mobile, 2 en sm o más grande. --}}
        <div class="grid grid-cols-1 gap-4 px-4 pt-4 sm:grid-cols-2 sm:px-6 sm:pt-6 lg:px-8">
            <x-ui.select
                label="Materia"
                name="materia"
                id="materia_reporte"
                x-model="materiaId"
                :options="$opcionesMaterias"
                placeholder="Selecciona una materia"
                required
            />

            <div>
                <label for="examen_reporte" class="block mb-2.5 text-sm font-medium text-heading">
                    Examen <span class="text-fg-danger-strong" aria-hidden="true">*</span>
                </label>
                <select
                    name="examen"
                    id="examen_reporte"
                    x-model="examenId"
                    :disabled="! materiaId"
                    class="block w-full px-3 py-2.5 border text-sm rounded-base shadow-xs placeholder:text-body bg-neutral-secondary-medium border-default-medium text-heading focus:ring-brand focus:border-brand disabled:opacity-50"
                >
                    <option value="" disabled>Selecciona un examen</option>
                    <template x-for="examen in examenesVisibles" :key="examen.id">
                        <option :value="examen.id" x-text="examen.etiqueta"></option>
                    </template>
                </select>
            </div>
        </div>

        <p x-show="materiaId && examenesVisibles.length === 0" class="px-4 mt-4 text-sm text-body sm:px-6 lg:px-8">
            No hay exámenes para esta materia.
        </p>

        <div class="mt-6">
            @php
                $tabClases = 'shrink-0 whitespace-nowrap inline-flex items-center justify-center box-border border focus:ring-4 shadow-xs font-medium leading-5 rounded-base focus:outline-none px-4 py-2.5 text-sm';
                $tabActivo = 'text-white bg-brand border-transparent hover:bg-brand-strong focus:ring-brand-medium';
                $tabInactivo = 'text-body bg-neutral-secondary-medium border-default-medium hover:bg-neutral-tertiary-medium hover:text-heading focus:ring-neutral-tertiary';
            @endphp

            @if (! $soloTab)
                <nav class="flex gap-2 overflow-x-auto px-4 sm:px-6 lg:px-8" aria-label="Tipos de reporte">
                    <button type="button" @click="tab = 'asistencia'" :class="tab === 'asistencia' ? '{{ $tabActivo }}' : '{{ $tabInactivo }}'" class="{{ $tabClases }}">Reporte de asistencia</button>
                    <button type="button" @click="tab = 'ingresos'" :class="tab === 'ingresos' ? '{{ $tabActivo }}' : '{{ $tabInactivo }}'" class="{{ $tabClases }}">Reporte de intentos no autorizados</button>
                    <button type="button" @click="tab = 'horarios'" :class="tab === 'horarios' ? '{{ $tabActivo }}' : '{{ $tabInactivo }}'" class="{{ $tabClases }}">Reporte de horarios de ingreso</button>
                </nav>
            @endif

            @if ($soloTab === null || $soloTab === 'asistencia')
                <section x-show="tab === 'asistencia' && materiaId && examenId" x-cloak class="mt-4 px-4 sm:px-6 lg:px-8">
                    @include('partials.reportes.asistencia')
                </section>
            @endif
            @if ($soloTab === null || $soloTab === 'ingresos')
                <section x-show="tab === 'ingresos' && materiaId && examenId" x-cloak class="mt-4 px-4 sm:px-6 lg:px-8">
                    @include('partials.reportes.ingresos-ilegales')
                </section>
            @endif
            @if ($soloTab === null || $soloTab === 'horarios')
                <section x-show="tab === 'horarios' && materiaId && examenId" x-cloak class="mt-4 px-4 sm:px-6 lg:px-8">
                    @include('partials.reportes.horario-ingreso')
                </section>
            @endif
        </div>
    </div>
@endsection

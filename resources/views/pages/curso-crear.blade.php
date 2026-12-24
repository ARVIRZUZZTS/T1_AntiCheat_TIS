{{--
    @file    curso-crear.blade.php
    @author  Valery D. Ortuno P <valerydariana98@gmail.com>
    @updated 2026-11-30

    Formulario de curso con buscador de materia y errores reactivos en Alpine.

    @changelog
    - [Valery D. Ortuno P] Formulario, aviso de duplicado y grupo alfanumérico.
    - [Diego Tejerina] Buscador de materias del catálogo.
--}}

@php
    $mensajes = collect($errors->messages())
        ->map(fn (array $lista): string => (string) ($lista[0] ?? ''))
        ->filter()
        ->all();

    $claseError = 'bg-danger-soft! border-danger-subtle! text-fg-danger-strong! focus:ring-danger! focus:border-danger!';
@endphp

@extends('layouts.app')

@section('title', 'Crear curso')

@section('content')
    <div class="px-4 py-4 sm:px-6 sm:py-6 lg:px-8">
        <div class="mx-auto w-full max-w-2xl rounded-base border border-default bg-neutral-primary-soft p-4 shadow-sm md:p-6"
             x-data="{
                 grupo: @js(old('grupo', '')),
                 gestion: @js((string) old('gestion', '')),
                 anio: @js((string) old('anio', now()->year)),
                 errores: @js($mensajes),

                 init() {
                     ['grupo', 'gestion', 'anio'].forEach((campo) => {
                         this.$watch(campo, () => this.limpiarErrores([campo, 'curso']));
                     });
                 },
                 limpiarErrores(campos) {
                     this.errores = Object.fromEntries(
                         Object.entries(this.errores).filter(([clave]) => ! campos.includes(clave))
                     );
                 },
                 errorDe(campo) {
                     return this.errores[campo] ?? '';
                 },
                 claseErrorDe(campo) {
                     return this.errorDe(campo) || this.errorDe('curso') ? '{{ $claseError }}' : '';
                 },
                 // Solo letras y numeros en mayusculas, hasta 4 (1, 1A, JJ).
                 sanearGrupo() {
                     this.grupo = this.grupo.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 4);
                 },
                 sanearAnio() {
                     this.anio = this.anio.replace(/\D/g, '').slice(0, 4);
                 }
             }">
            <form method="POST" action="{{ route('cursos.store') }}" class="space-y-4">
                @csrf

                {{-- Curso repetido: aviso general arriba del formulario. --}}
                <div x-show="errorDe('curso')" x-cloak>
                    <x-ui.alert type="danger" class="mb-0!">
                        <span x-text="errorDe('curso')"></span>
                    </x-ui.alert>
                </div>

                <x-ui.selector-materia
                    name="id_materia"
                    :materias="$materias"
                    :selected="old('id_materia')"
                    :error="$errors->first('id_materia') ?: $errors->first('materia')"
                />

                <div>
                    <x-ui.input
                        label="Grupo"
                        id="grupo_curso"
                        name="grupo"
                        maxlength="4"
                        placeholder="Ej: 1, 1A, JJ"
                        x-model="grupo"
                        @input="sanearGrupo()"
                        x-bind:class="claseErrorDe('grupo')"
                        x-bind:aria-invalid="claseErrorDe('grupo') ? 'true' : null"
                        required
                    />
                    <p x-show="errorDe('grupo')" x-text="errorDe('grupo')" x-cloak
                       class="mt-1 text-sm text-fg-danger-strong"></p>
                </div>

                <div>
                    <x-ui.select
                        label="Gestion"
                        id="gestion_curso"
                        name="gestion"
                        :options="$gestiones"
                        :selected="old('gestion')"
                        placeholder="Seleccione la gestion"
                        x-model="gestion"
                        x-bind:class="claseErrorDe('gestion')"
                        x-bind:aria-invalid="claseErrorDe('gestion') ? 'true' : null"
                        required
                    />
                    <p x-show="errorDe('gestion')" x-text="errorDe('gestion')" x-cloak
                       class="mt-1 text-sm text-fg-danger-strong"></p>
                </div>

                <div>
                    <x-ui.input
                        label="Año"
                        id="anio_curso"
                        name="anio"
                        inputmode="numeric"
                        maxlength="4"
                        placeholder="Ingrese el año"
                        x-model="anio"
                        @input="sanearAnio()"
                        x-bind:class="claseErrorDe('anio')"
                        x-bind:aria-invalid="claseErrorDe('anio') ? 'true' : null"
                        required
                    />
                    <p x-show="errorDe('anio')" x-text="errorDe('anio')" x-cloak
                       class="mt-1 text-sm text-fg-danger-strong"></p>
                </div>

                <div class="flex flex-col-reverse gap-[2vh] border-t border-default pt-4 sm:flex-row">
                    <x-ui.button-cancelar class="flex-1" @click="window.location.href = {{ \Illuminate\Support\Js::from(route('cursos')) }}">Cancelar</x-ui.button-cancelar>
                    <x-ui.button type="submit" variant="default" class="flex-1">Crear curso</x-ui.button>
                </div>
            </form>
        </div>
    </div>
@endsection

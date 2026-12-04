{{--
    @file    select.blade.php
    @author  Valery D. Ortuno P. <valerydariana98@gmail.com>
    @updated 2026-11-14

    Selector con etiqueta, estado de error y opciones como mapa o lista.

    @changelog
    - [Valery D. Ortuno P] Selector, errores y marcador de obligatorio.
    - [T1] Soporte de claves numéricas en opciones.
    - [Alex Candia] Atributo HTML `required`.
--}}

@props([
    'label' => null,
    'name' => null,
    'id' => null,
    'options' => [],
    'selected' => null,
    'placeholder' => null,
    'error' => null,
    'required' => false,
])

@php
    $inputId = $id ?? $name;
    $stateClass = $error
        ? 'bg-danger-soft border-danger-subtle text-fg-danger-strong focus:ring-danger focus:border-danger'
        : 'bg-neutral-secondary-medium border-default-medium text-heading focus:ring-brand focus:border-brand';

    // Un arreglo asociativo usa su clave como valor de la opción (catálogos
    // id ⇒ nombre); una lista simple sin claves propias usa la etiqueta.
    $valorPorClave = ! array_is_list($options);
@endphp

<div>
    @if ($label)
        <label for="{{ $inputId }}" class="block mb-2.5 text-sm font-medium text-heading">{{ $label }}@if ($required) <span class="text-fg-danger-strong" aria-hidden="true">*</span>@endif</label>
    @endif

    <select name="{{ $name }}" id="{{ $inputId }}"
            {{ $attributes->merge(['class' => 'block w-full px-3 py-2.5 border text-sm rounded-base shadow-xs placeholder:text-body ' . $stateClass]) }}
            @required($required)
            @if ($error) aria-invalid="true" @endif>
        @if ($placeholder)
            <option value="" disabled @if (! $selected) selected @endif>{{ $placeholder }}</option>
        @endif

        @foreach ($options as $value => $label)
            @php $valorOpcion = $valorPorClave ? $value : $label; @endphp
            <option value="{{ $valorOpcion }}" @selected((string) $selected === (string) $valorOpcion)>
                {{ $label }}
            </option>
        @endforeach
    </select>

    @if ($error)
        <p class="mt-1 text-sm text-fg-danger-strong">{{ $error }}</p>
    @endif
</div>

{{--
    @file    checkbox.blade.php
    @author  Alex Candia <alex.leonar.candia@gmail.com>
    @updated 2026-10-05

    Casilla con etiqueta y ayuda opcional; los atributos se aplican al input.

    @changelog
    - [Alex Candia] Casilla y soporte de atributos para Alpine.
--}}

@props([
    'label' => null,
    'name' => null,
    'id' => null,
    'value' => null,
    'checked' => false,
    'disabled' => false,
])

@php
    $inputId = $id ?? $name;
    $stateClass = $disabled
        ? 'border-light'
        : 'border-default-medium focus:ring-brand-soft';
@endphp

<div class="flex items-center">
    <input id="{{ $inputId }}" type="checkbox" name="{{ $name }}"
           @if ($value !== null) value="{{ $value }}" @endif
           {{ $attributes->merge(['class' => 'w-4 h-4 shrink-0 rounded-xs bg-neutral-secondary-medium focus:ring-2 ' . $stateClass]) }}
           @checked($checked) @disabled($disabled) />

    <label for="{{ $inputId }}" @class([
        'ms-2 text-sm font-medium select-none',
        'text-fg-disabled' => $disabled,
        'text-heading' => ! $disabled,
    ])>
        {{ $label }}
        {{ $slot }}
    </label>
</div>

{{--
    @file    table.blade.php
    @author  David E. Chavez T. <virzuzz12345@gmail.com>
    @updated 2026-11-09

    Tabla con filas configurables o slot `body`, ancho mínimo y estado vacío.
    Las claves `__rowClass`, `__xShow` y `__rowAttrs` configuran cada fila.

    @changelog
    - [David E. Chavez T.] Tabla inicial.
    - [Alisson D. Alvarado, T1] Visibilidad y atributos por fila.
    - [Diego Tejerina] Ancho mínimo y desplazamiento horizontal.
    - [Alex Candia] Slot para filas dinámicas de Alpine.
    - [OchoaCesar] Mensaje de tabla vacía.
--}}

@props([
    'headers' => [],
    'rows' => [],
    'compact' => false,
    'minWidth' => null,
    'empty' => null,
])

@php
    $cellPad = $compact ? 'px-4 py-2.5' : 'px-6 py-4';
@endphp

<div class="relative overflow-x-auto bg-neutral-primary-soft shadow-xs rounded-base border border-default">
    <table class="w-full text-sm text-left rtl:text-right text-body {{ $minWidth }}">
        <thead class="text-sm text-body bg-neutral-secondary-soft border-b rounded-base border-default">
            <tr>
                @foreach ($headers as $header)
                    <th scope="col" class="px-6 py-3 font-medium">{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @if (isset($body) && $body->isNotEmpty())
                {{ $body }}
            @elseif ($empty !== null && count($rows) === 0)
                <tr class="bg-neutral-primary">
                    <td colspan="{{ count($headers) }}" class="{{ $cellPad }} text-center">{{ $empty }}</td>
                </tr>
            @else
                @foreach ($rows as $row)
                    @if (is_array($row) && array_key_exists('__separator', $row))
                        <tr>
                            <td colspan="{{ count($headers) }}" class="px-4 py-2">
                                <hr class="border-default">
                            </td>
                        </tr>
                        @continue
                    @endif
                    @php
                        $rowClass = is_array($row) ? ($row['__rowClass'] ?? null) : null;
                        $rowXShow = is_array($row) ? ($row['__xShow'] ?? null) : null;
                        $rowAttrs = is_array($row) ? ($row['__rowAttrs'] ?? []) : [];
                    @endphp
                    <tr @class([
                        $loop->last ? 'bg-neutral-primary' : 'bg-neutral-primary border-b border-default',
                        $rowClass => $rowClass,
                    ]) @foreach ($rowAttrs as $attr => $valor) {{ $attr }}="{{ $valor }}" @endforeach @if ($rowXShow !== null) x-show="{{ $rowXShow }}" @endif>
                        @foreach ($row as $key => $cell)
                            @continue(in_array($key, ['__rowClass', '__xShow', '__rowAttrs'], true))
                            @if (is_array($cell) && ! empty($cell['html']))
                                <td class="{{ $cellPad }}">{!! $cell['html'] !!}</td>
                            @elseif (is_array($cell) && ! empty($cell['heading']))
                                <th scope="row" class="{{ $cellPad }} font-medium text-heading whitespace-nowrap">{{ $cell['value'] }}</th>
                            @else
                                <td class="{{ $cellPad }}">{{ is_array($cell) ? $cell['value'] : $cell }}</td>
                            @endif
                        @endforeach
                    </tr>
                @endforeach
            @endif
        </tbody>
    </table>

    @if ($slot->isNotEmpty())
        {{ $slot }}
    @endif
</div>

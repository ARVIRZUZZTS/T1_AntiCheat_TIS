{{--
    @file    notificacion-card.blade.php
    @author  Alisson D. Alvarado <alvaradoalissondalet@gmail.com>
    @updated 2026-10-11

    Tarjeta informativa de notificación con presentación según el tipo.

    @changelog
    - [Alisson D. Alvarado] Tarjetas informativas de notificación.
    - [OchoaCesar] Integración inicial del detalle de incidencias.
--}}

@props([
    'id' => 0,
    'tipo' => 'posible_tramposo',
    'titulo' => null,
    'auxiliar' => '',
    'estudiante' => '',
    'examen' => '',
    'materia' => '',
    'hace' => '',
    'detalleHref' => '#',
    'descripcion' => null,
])

@php
    $esCentral = $tipo === 'central_riesgo';

    $titulo ??= $esCentral
        ? 'Estudiante ingresado a central de riesgo'
        : 'Posible Tramposo';

    $descripcion ??= $esCentral
        ? trim(sprintf(
            'El estudiante %s fue ingresado a la central de riesgo en la materia de %s',
            $estudiante,
            $materia
        ))
        : trim(sprintf(
            'El auxiliar %s registró al estudiante %s como posible tramposo en el examen de %s de la materia %s.',
            $auxiliar,
            $estudiante,
            $examen,
            $materia
        ));
@endphp

<div {{ $attributes->merge(['class' => 'js-notificacion relative flex items-start gap-3 sm:gap-4 rounded-2xl border border-light bg-neutral-primary-soft p-4 sm:p-5 shadow-xs']) }}>
    @if ($esCentral)
        <span class="shrink-0 inline-flex items-center justify-center w-11 h-11 bg-danger-soft rounded-xl">
            <svg class="w-6 h-6 text-danger" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2"/><path stroke="currentColor" stroke-linecap="round" stroke-width="2" d="M5.6 5.6l12.8 12.8"/></svg>
        </span>
    @else
        <span class="shrink-0 inline-flex items-center justify-center w-11 h-11 bg-warning-soft rounded-xl">
            <svg class="w-6 h-6 text-warning" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0ZM12 9v4m0 4h.01"/></svg>
        </span>
    @endif

    <div class="flex-1 min-w-0">
        <h3 class="text-sm font-bold leading-snug text-heading break-words">{{ $titulo }}</h3>
        <p class="js-descripcion mt-1 text-sm text-body break-words">{{ $descripcion }}</p>
        <p class="mt-2 text-sm text-body">
            {{ $esCentral
                ? 'Dirigete a la central de riesgos para ver el detalle completo'
                : 'Dirigete a la central de riesgos para aceptar o rechazar a este estudiante' }}
        </p>
        <span class="js-hace mt-3 block text-xs text-muted">{{ $hace }}</span>
    </div>
</div>

{{--
    @file    campos-incidencia.blade.php
    @author  Valery D. Ortuno P <valerydariana98@gmail.com>
    @updated 2026-11-07

    Campos compartidos de incidencias para ingreso y monitor (HU 5).
    Requiere `ahora`, `motivos` y `detalle` en el estado Alpine contenedor.

    @changelog
    - [Valery D. Ortuno P] Campos compartidos y selección de varios motivos.
--}}

@php
    use App\Enums\Motivo;
    use App\Services\CentralRiesgo\RegistrarIncidenciaService;

    $motivos = $contexto === 'ingreso' ? Motivo::paraIngreso() : Motivo::paraMonitor();
    $maximo = RegistrarIncidenciaService::DESCRIPCION_MAXIMO;
@endphp

<dl class="space-y-3 rounded-base border border-default bg-neutral-secondary-soft p-3 text-sm">
    <div>
        <dt class="text-xs text-muted">Fecha y hora del registro</dt>
        <dd class="font-medium text-heading" x-text="ahora"></dd>
    </div>
    <div>
        <dt class="text-xs text-muted">Estado de la incidencia</dt>
        <dd>
            <x-ui.badge :type="$comoAuxiliar ? 'status-en-revision' : 'status-central-riesgos'" class="font-semibold">
                {{ $comoAuxiliar ? 'En revision' : 'Confirmado' }}
            </x-ui.badge>
        </dd>
    </div>
</dl>

<div>
    <p class="mb-2 text-sm font-medium text-heading">Motivo de la incidencia <span class="text-fg-danger-strong" aria-hidden="true">*</span></p>
    <p class="-mt-1 mb-2 text-xs text-muted">Puede marcar uno o varios.</p>
    <div class="space-y-2">
        @foreach ($motivos as $item)
            <label
                for="{{ $prefijo }}-motivo-{{ $item->name }}"
                class="flex cursor-pointer items-center gap-3 rounded-base p-3 transition"
                :class="motivos.includes(@js($item->value))
                    ? 'border-2 border-brand bg-brand-softer'
                    : 'border border-light hover:bg-neutral-secondary-soft'"
            >
                <input
                    type="checkbox"
                    id="{{ $prefijo }}-motivo-{{ $item->name }}"
                    value="{{ $item->value }}"
                    x-model="motivos"
                    class="h-4 w-4 shrink-0 rounded-xs accent-brand"
                >
                <span class="text-sm text-heading">{{ $item->etiqueta() }}</span>
            </label>
        @endforeach
    </div>
</div>

<div>
    <label for="{{ $prefijo }}-evidencia" class="mb-2 block text-sm font-medium text-heading">
        Evidencia (opcional)
    </label>
    <div class="flex w-full min-w-0 max-w-full items-center gap-2 overflow-hidden rounded-base border border-default-medium bg-neutral-secondary-medium p-2">
        <input
            id="{{ $prefijo }}-evidencia"
            type="file"
            accept="image/jpeg,image/png,image/webp"
            wire:model.live="evidenciaIncidencia"
            @change="evidenciaNombre = $event.target.files?.[0]?.name || ''"
            class="peer sr-only"
            aria-describedby="{{ $prefijo }}-evidencia-ayuda"
        >
        <label
            for="{{ $prefijo }}-evidencia"
            class="inline-flex shrink-0 cursor-pointer items-center rounded-base bg-neutral-tertiary px-3 py-2 text-xs font-medium text-heading hover:bg-neutral-quaternary peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-brand"
        >Elegir imagen</label>
        <span class="min-w-0 flex-1 truncate text-xs text-body" aria-live="polite" x-text="evidenciaNombre || 'Ninguna imagen seleccionada'"></span>
    </div>
    <p id="{{ $prefijo }}-evidencia-ayuda" class="mt-1 text-xs text-muted">JPG, PNG o WebP. Maximo 5 MB.</p>
    <p wire:loading wire:target="evidenciaIncidencia" class="mt-1 break-words text-xs text-fg-brand">Cargando imagen…</p>
    @if ($evidenciaSeleccionada ?? false)
        <p class="mt-1 break-words text-xs text-fg-success-strong" role="status">Imagen cargada y lista para guardar.</p>
    @endif
    @error('evidenciaIncidencia')
        <p class="mt-1 break-words text-xs text-fg-danger-strong" role="alert">{{ $message }}</p>
    @enderror
</div>

<div>
    <label for="{{ $prefijo }}-detalle" class="mb-2 block text-sm font-medium text-heading">
        Descripcion del hecho
        <span x-show="motivos.includes(@js(Motivo::Otro->value))" class="text-fg-danger-strong" aria-hidden="true">*</span>
    </label>
    <textarea
        id="{{ $prefijo }}-detalle"
        rows="3"
        maxlength="{{ $maximo }}"
        placeholder="Describa lo observado"
        x-model="detalle"
        class="block w-full rounded-base border border-default-medium bg-neutral-secondary-medium p-3 text-sm text-heading shadow-xs placeholder:text-body focus:border-brand focus:ring-brand"
    ></textarea>
    <p class="mt-1 text-xs text-muted"><span x-text="detalle.length"></span>/{{ $maximo }}</p>
</div>

{{--
    @file    acceso-monitor.blade.php
    @author  David E. Chavez T. <virzuzz12345@gmail.com>
    Lista próximos exámenes y permite iniciar el monitor cuando corresponde.
    El componente proporciona el layout; no debe extenderse nuevamente aquí.

    @changelog
    - [David E. Chavez T.] Vista inicial de acceso.
    - [Diego Tejerina] Tarjetas y eliminación del layout duplicado.
    - [Valery D. Ortuno P] Botón de inicio según permisos de monitor.
--}}

@section('title', 'Próximos Exámenes')

@section('subtitle', $this->textoProximosExamenes())

@php
    use Illuminate\Support\Carbon;

    $proximos = $this->proximosExamenes();

    $etiquetasEstado = [
        'proximo' => 'Próximo',
        'registro_abierto' => 'Por iniciar',
        'en_curso' => 'En curso',
        'finalizado' => 'Finalizado',
    ];
@endphp

<div class="flex flex-col gap-6 px-[2vh] mt-[2vh]">
    <p class="text-sm text-muted">El ingreso y el monitor se abren 15 min antes del inicio.</p>
    <h2 class="text-lg font-semibold text-heading">Próximos exámenes</h2>

    @if ($proximos->isEmpty())
        <p class="rounded-base border border-default bg-neutral-primary-soft p-8 text-center text-sm text-body shadow-xs">
            No hay exámenes próximos.
        </p>
    @else
        <ul class="flex flex-col gap-4">
            @foreach ($proximos as $examen)
                @php
                    $destacado = $examen['estado'] === 'registro_abierto';
                    $puedeIniciar = $examen['es_hoy']
                        && in_array($examen['estado'], ['registro_abierto', 'en_curso'], true)
                        && ($examen['puede_monitor'] ?? true);
                @endphp
                <li @class([
                        'flex flex-col gap-4 border bg-neutral-primary-soft rounded-base shadow-xs px-5 py-6 sm:px-8',
                        'border-brand ring-2 ring-brand' => $destacado,
                        'border-default' => ! $destacado,
                    ])>
                    <div style="display:flex; justify-content:space-between; width:100%; gap:1rem; flex-wrap:wrap; align-items:center;">
                        <div class="flex items-center gap-4 lg:w-72">
                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-brand-softer text-fg-brand-strong">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/></svg>
                            </div>
                            <div class="flex min-w-0 flex-col items-start gap-1">
                                <h3 class="text-xl font-bold text-heading">{{ $examen['tipo'] }}</h3>
                                <span class="inline-flex items-center px-1.5 py-0.5 text-xs font-medium rounded-full border bg-neutral-secondary-medium border-default-medium text-heading">
                                    {{ $etiquetasEstado[$examen['estado']] ?? '—' }}
                                </span>
                            </div>
                        </div>

                        <div class="font-bold text-heading">
                            Faltan: {{ $examen['tiempo_restante'] }}
                        </div>

                        <div class="flex flex-col gap-1 text-sm text-body w-[30%] min-w-0 break-words">
                            <span>Materia: {{ $examen['materias'] ?: '—' }}</span>
                            <span>Fecha: {{ Carbon::parse($examen['fecha'])->format('d-m-Y') }}</span>
                            <span>Horario: {{ $examen['hora_inicio'] }}{{ $examen['hora_fin'] ? ' - '.$examen['hora_fin'] : '' }}</span>
                            <span>Ambientes: {{ $examen['ambientes'] ?: '—' }}</span>
                        </div>
                    </div>

                    @if ($puedeIniciar)
                        <div class="flex justify-end">
                            <x-ui.button variant="default" :href="route('monitoreo.ingreso')">Iniciar</x-ui.button>
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</div>

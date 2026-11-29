{{--
    @file    cursos.blade.php
    @author  T1 - Tech One SRL
    @created 2026-11-30
    @description
    Reporte "Cursos" del administrador: tabla paginada (curso, docente, estado,
    alumnos, exámenes). Solo lectura. Lógica en
    App\Livewire\Admin\Reportes\Cursos y ReportesAdminService.
--}}
@section('title', 'Reporte de cursos')
@section('subtitle', 'Cursos, su docente, alumnos y exámenes')

<div class="flex flex-col gap-4 px-4 py-4 sm:px-6 sm:py-6 lg:px-8">
    <x-ui.table compact :headers="['CURSO', 'DOCENTE', 'ESTADO', 'ALUMNOS', 'EXÁMENES']">
        <x-slot:body>
            @forelse ($cursos as $c)
                @php
                    $badge = $c->estado === 'EnCurso' ? 'status-habilitado'
                        : ($c->estado === 'Archivado' ? 'gray' : 'status-pendiente');
                @endphp
                <tr wire:key="rep-cur-{{ $c->id_curso }}" @class(['bg-neutral-primary', 'border-b border-default' => ! $loop->last])>
                    <th scope="row" class="px-4 py-2.5 font-medium text-heading">{{ $c->nombre_curso }}</th>
                    <td class="px-4 py-2.5 text-body">{{ $c->docente ?? '—' }}</td>
                    <td class="px-4 py-2.5"><x-ui.badge :type="$badge">{{ $c->estado }}</x-ui.badge></td>
                    <td class="px-4 py-2.5 text-body">{{ $c->alumnos }}</td>
                    <td class="px-4 py-2.5 text-body">{{ $c->examenes }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-sm text-body">No hay cursos registrados.</td></tr>
            @endforelse
        </x-slot:body>
    </x-ui.table>

    <div>{{ $cursos->links() }}</div>
</div>

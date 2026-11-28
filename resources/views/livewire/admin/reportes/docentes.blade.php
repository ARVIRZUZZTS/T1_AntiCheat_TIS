{{--
    @file    docentes.blade.php
    @author  T1 - Tech One SRL
    @created 2026-11-30
    @description
    Reporte "Docentes" del administrador: tabla paginada (docente, correo,
    estado, cursos, alumnos). Solo lectura. Lógica en
    App\Livewire\Admin\Reportes\Docentes y ReportesAdminService.
--}}
@section('title', 'Reporte de docentes')
@section('subtitle', 'Docentes, su estado y sus cursos/alumnos')

<div class="flex flex-col gap-4 px-4 py-4 sm:px-6 sm:py-6 lg:px-8">
    <x-ui.table compact :headers="['DOCENTE', 'CORREO', 'ESTADO', 'CURSOS', 'ALUMNOS']">
        <x-slot:body>
            @forelse ($docentes as $d)
                @php
                    $badge = $d->estado_cuenta === 'habilitada' ? 'status-habilitado'
                        : (in_array($d->estado_cuenta, ['eliminada', 'rechazada'], true) ? 'danger' : 'status-no-habilitado');
                    $nombre = trim(((string) $d->nombre).' '.((string) $d->apellido));
                @endphp
                <tr wire:key="rep-doc-{{ $d->id_usuario }}" @class(['bg-neutral-primary', 'border-b border-default' => ! $loop->last])>
                    <th scope="row" class="px-4 py-2.5 font-medium text-heading">
                        <span class="block wrap-break-word">{{ $nombre !== '' ? $nombre : $d->nombre_usuario }}</span>
                        <span class="mt-0.5 block text-xs text-body">{{ $d->nombre_usuario }}</span>
                    </th>
                    <td class="px-4 py-2.5 text-body break-all">{{ $d->correo !== null && $d->correo !== '' ? $d->correo : '—' }}</td>
                    <td class="px-4 py-2.5"><x-ui.badge :type="$badge">{{ ucfirst($d->estado_cuenta) }}</x-ui.badge></td>
                    <td class="px-4 py-2.5 text-body">{{ $d->cursos }}</td>
                    <td class="px-4 py-2.5 text-body">{{ $d->alumnos }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-sm text-body">No hay docentes registrados.</td></tr>
            @endforelse
        </x-slot:body>
    </x-ui.table>

    <div>{{ $docentes->links() }}</div>
</div>

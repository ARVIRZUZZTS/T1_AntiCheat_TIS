<?php

/**
 * @file    ListarExamenesAuxiliarService.php
 *
 * @author  Valery D. Ortuno P <valerydariana98@gmail.com>
 *
 * @created 2026-11-22
 *
 * @description
 * Examenes del auxiliar para su seccion "Examenes > Ver examenes" (HU 24):
 * todos los examenes de sus cursos activos y los examenes a los que lo
 * asignaron sueltos. Devuelve cada examen con el mismo formato que el listado
 * del docente (GET /api/examenes), porque la pagina del auxiliar usa la misma
 * vista (partials/examenes-lista). Se puede acotar a uno de sus cursos.
 *
 * Sale en dos consultas (la base remota pesa ~380 ms por viaje): una con los
 * examenes, sus cursos y sus ingresos, y otra con los ambientes.
 *
 * @changelog
 * - 2026-11-22  [Valery D. Ortuno P]  feat: creacion inicial (HU 24).
 * - 2026-11-24  [Alisson D. Alvarado <alvaradoalissondalet@gmail.com>]  fix:
 *   excluir asignaciones a examenes sin permisos habilitados.
 * - 2026-11-24  [Alisson D. Alvarado <alvaradoalissondalet@gmail.com>]  feat:
 *   entregar los nombres por separado para filtrar examenes compartidos.
 * - 2026-11-28  [Valery D. Ortuno P]  refactor: mismo formato que el listado
 *   del docente (Ver examenes del auxiliar usa su misma vista) y filtro por
 *   curso; salen acceso y origen, que eran de la vista anterior.
 *
 * @see  App\Http\Controllers\Api\ExamenAuxiliarController
 * @see  App\Services\Auxiliar\AccesoAuxiliarService
 */

namespace App\Services\Auxiliar;

use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ListarExamenesAuxiliarService
{
    public const PROGRAMADO = 'Programado';

    public const EN_CURSO = 'En curso';

    public const FINALIZADO = 'Finalizado';

    /**
     * @param  int  $idAuxiliar  Auxiliar autenticado.
     * @param  int|null  $idCurso  Solo los examenes de este curso (null = todos).
     * @return list<array<string, mixed>> Proximos primero (del mas cercano) y
     *                                    los finalizados al final.
     */
    public function ejecutar(int $idAuxiliar, ?int $idCurso = null): array
    {
        // Una fila por (examen, curso del examen), con la marca de si el
        // auxiliar tiene ese curso activo.
        $filas = DB::table('examen as e')
            ->join('examen_curso as ec', 'ec.id_examen', '=', 'e.id_examen')
            ->join('curso as c', 'c.id_curso', '=', 'ec.id_curso')
            ->leftJoin('tipo_examen as t', 't.id_tipo_examen', '=', 'e.tipo_examen')
            ->leftJoin('auxiliar_curso as ac', fn (JoinClause $union) => $union
                ->on('ac.id_curso', '=', 'c.id_curso')
                ->where('ac.id_auxiliar', '=', $idAuxiliar)
                ->where('ac.estado', '=', AccesoAuxiliarService::ESTADO_ACTIVO))
            ->leftJoin('auxiliar_examen as ae', fn (JoinClause $union) => $union
                ->on('ae.id_examen', '=', 'e.id_examen')
                ->where('ae.id_auxiliar', '=', $idAuxiliar))
            ->whereIn('e.id_examen', $this->idsAsignados($idAuxiliar))
            ->select([
                'e.id_examen', 'e.fecha', 'e.hora_inicio', 'e.duracion', 'e.nombre_examen', 't.nombre_tipo_examen',
                'c.id_curso', 'c.nombre_curso', 'ac.id_auxiliar as curso_asignado',
                'ae.ver_ingreso', 'ae.ver_monitor',
            ])
            ->selectRaw('(select count(*) from registro_asistencia ra where ra.id_examen = e.id_examen) as ingresados')
            ->get();

        if ($idCurso !== null) {
            $conCurso = $filas->where('id_curso', $idCurso)->pluck('id_examen')->unique()->all();
            $filas = $filas->whereIn('id_examen', $conCurso);
        }

        if ($filas->isEmpty()) {
            return [];
        }

        $ambientes = DB::table('examen_ambiente as ea')
            ->join('ambiente as a', 'a.id_ambiente', '=', 'ea.id_ambiente')
            ->whereIn('ea.id_examen', $filas->pluck('id_examen')->unique()->values())
            ->orderBy('a.nombre_ambiente')
            ->get(['ea.id_examen', 'a.id_ambiente', 'a.nombre_ambiente'])
            ->groupBy('id_examen');

        $ahora = now();

        return $filas->groupBy('id_examen')
            ->map(fn (Collection $grupo): array => $this->examen($grupo, $ambientes->get($grupo->first()->id_examen, collect()), $ahora))
            ->sortBy([['grupo', 'asc'], ['clave', 'asc']])
            ->map(fn (array $examen): array => collect($examen)->except(['grupo', 'clave'])->all())
            ->values()
            ->all();
    }

    /**
     * Ids de los examenes asignados: los de sus cursos activos y los sueltos.
     */
    private function idsAsignados(int $idAuxiliar): Builder
    {
        $porCurso = DB::table('examen_curso as ec2')
            ->join('auxiliar_curso as ac2', 'ac2.id_curso', '=', 'ec2.id_curso')
            ->where('ac2.id_auxiliar', $idAuxiliar)
            ->where('ac2.estado', AccesoAuxiliarService::ESTADO_ACTIVO)
            ->select('ec2.id_examen');

        return DB::table('auxiliar_examen')
            ->where('id_auxiliar', $idAuxiliar)
            ->where(fn (Builder $consulta) => $consulta
                ->where('ver_ingreso', true)
                ->orWhere('ver_monitor', true))
            ->select('id_examen')
            ->union($porCurso);
    }

    /**
     * Un examen con el formato del listado del docente.
     *
     * @param  Collection<int, object>  $grupo  Filas del examen (una por curso).
     * @param  Collection<int, object>  $ambientes
     * @return array<string, mixed>
     */
    private function examen(Collection $grupo, Collection $ambientes, Carbon $ahora): array
    {
        $fila = $grupo->first();

        $inicio = $fila->fecha && $fila->hora_inicio ? Carbon::parse(substr((string) $fila->fecha, 0, 10).' '.$fila->hora_inicio) : null;
        $fin = $inicio && $fila->duracion ? $inicio->copy()->addMinutes((int) $fila->duracion) : null;

        $estado = match (true) {
            $inicio === null || $ahora->lt($inicio) => self::PROGRAMADO,
            $fin === null || $ahora->lte($fin) => self::EN_CURSO,
            default => self::FINALIZADO,
        };

        $cursos = $grupo->unique('id_curso')->sortBy('nombre_curso')
            ->map(fn (object $curso): array => ['id' => (int) $curso->id_curso, 'nombre' => (string) $curso->nombre_curso])
            ->values()->all();

        // Como el docente ve sus cursos propios: el auxiliar ve los suyos, o
        // todos si lo asignaron al examen suelto.
        $asignados = $grupo->whereNotNull('curso_asignado')->pluck('nombre_curso')->unique()->sort()->values();

        // Por curso ve las dos paginas; si no, lo que marco el docente.
        if ($asignados->isNotEmpty()) {
            $acceso = 'Ingreso y Monitor';
            $origen = 'Por el curso '.$asignados->implode(', ');
        } else {
            $ingreso = (bool) $fila->ver_ingreso;
            $monitor = (bool) $fila->ver_monitor;
            $acceso = $ingreso && $monitor ? 'Ingreso y Monitor' : ($ingreso ? 'Solo Ingreso' : 'Solo Monitor');
            $origen = 'Asignado a este examen';
        }

        $tipo = trim((string) ($fila->nombre_examen ?? ''));
        $tipo = $tipo === '' ? trim((string) $fila->nombre_tipo_examen) : $tipo;

        return [
            'id' => (int) $fila->id_examen,
            // El auxiliar no es dueño ni anfitrion: sin etiquetas de compartido.
            'es_propio' => true,
            'es_anfitrion' => false,
            'tipo' => $tipo === '' ? null : $tipo,
            'fecha' => $fila->fecha === null ? null : substr((string) $fila->fecha, 0, 10),
            'hora_inicio' => $inicio?->format('H:i'),
            'hora_fin' => $fin?->format('H:i'),
            'duracion' => $fila->duracion === null ? null : (int) $fila->duracion,
            'cursos' => $cursos,
            'curso' => ($asignados->isNotEmpty() ? $asignados : collect($cursos)->pluck('nombre'))->implode(', '),
            'ingresados' => (int) $fila->ingresados,
            'ambientes' => $ambientes->map(fn (object $ambiente): array => [
                'id' => (int) $ambiente->id_ambiente,
                'nombre' => (string) $ambiente->nombre_ambiente,
            ])->values()->all(),
            'estado' => $estado,
            // Proximos primero (del mas cercano al mas lejano); los finalizados
            // al final, del mas reciente al mas antiguo. Orden numerico: hay
            // fechas viejas (1900) cuyo timestamp es negativo.
            'grupo' => $estado === self::FINALIZADO ? 1 : 0,
            'clave' => $estado === self::FINALIZADO
                ? -($inicio?->timestamp ?? PHP_INT_MIN + 1)
                : ($inicio?->timestamp ?? PHP_INT_MAX),
        ];
    }
}

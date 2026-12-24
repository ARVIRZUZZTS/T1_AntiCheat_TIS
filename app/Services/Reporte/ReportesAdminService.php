<?php

/**
 * @file    ReportesAdminService.php
 *
 * @author  T1 - Tech One SRL
 *
 * Reportes administrativos de docentes, cursos y sistema.
 * Las listas se paginan y sus conteos usan subconsultas para evitar N+1.
 *
 * @changelog
 * - [T1] Reportes generales del administrador.
 */

namespace App\Services\Reporte;

use App\Models\Rol;
use App\Services\Backup\GestionarRespaldosService;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class ReportesAdminService
{
    public function __construct(
        private readonly GestionarRespaldosService $respaldos,
    ) {}

    /** Docentes con su estado, nº de cursos y nº de alumnos distintos. */
    public function docentesQuery(): Builder
    {
        return DB::table('usuario as u')
            ->join('rol_usuario as ru', 'ru.id_usuario', '=', 'u.id_usuario')
            ->join('rol as r', 'r.id_rol', '=', 'ru.id_rol')
            ->where('r.nombre_rol', Rol::NOMBRE_DOCENTE)
            ->select('u.id_usuario', 'u.nombre_usuario', 'u.nombre', 'u.apellido', 'u.correo', 'u.estado_cuenta')
            ->selectSub(
                DB::table('curso')->selectRaw('count(*)')->whereColumn('curso.sis_doc', 'u.id_usuario'),
                'cursos',
            )
            ->selectSub(
                DB::table('estudiante_curso as ec')
                    ->join('curso as c', 'c.id_curso', '=', 'ec.id_curso')
                    ->selectRaw('count(distinct ec.sis_estudiante)')
                    ->whereColumn('c.sis_doc', 'u.id_usuario'),
                'alumnos',
            )
            ->orderBy('u.nombre_usuario');
    }

    /** Cursos con su docente, estado, nº de alumnos y nº de exámenes. */
    public function cursosQuery(): Builder
    {
        return DB::table('curso as c')
            ->leftJoin('usuario as u', 'u.id_usuario', '=', 'c.sis_doc')
            ->select('c.id_curso', 'c.nombre_curso', 'c.estado', 'u.nombre_usuario as docente')
            ->selectSub(
                DB::table('estudiante_curso as ec')->selectRaw('count(*)')->whereColumn('ec.id_curso', 'c.id_curso'),
                'alumnos',
            )
            ->selectSub(
                DB::table('examen_curso as xc')->selectRaw('count(*)')->whereColumn('xc.id_curso', 'c.id_curso'),
                'examenes',
            )
            ->orderBy('c.nombre_curso');
    }

    /**
     * Métricas de funcionamiento del sistema.
     *
     * @return array<string, mixed>
     */
    public function metricasSistema(): array
    {
        $porRol = DB::table('rol as r')
            ->leftJoin('rol_usuario as ru', 'ru.id_rol', '=', 'r.id_rol')
            ->groupBy('r.nombre_rol')
            ->selectRaw('r.nombre_rol as rol, count(ru.id_usuario) as total')
            ->get()
            ->pluck('total', 'rol');

        $porEstado = DB::table('usuario')
            ->groupBy('estado_cuenta')
            ->selectRaw('estado_cuenta, count(*) as total')
            ->get()
            ->pluck('total', 'estado_cuenta');

        $accionesBitacora = DB::table('bitacora')
            ->groupBy('accion')
            ->selectRaw('accion, count(*) as total')
            ->orderByRaw('count(*) desc')
            ->get()
            ->pluck('total', 'accion');

        return [
            'usuariosPorRol' => $porRol->map(fn ($n) => (int) $n)->all(),
            'usuariosPorEstado' => $porEstado->map(fn ($n) => (int) $n)->all(),
            'totalCursos' => (int) DB::table('curso')->count(),
            'totalExamenes' => (int) DB::table('examen')->count(),
            'totalEstudiantes' => (int) DB::table('estudiante')->count(),
            'totalAccionesBitacora' => (int) DB::table('bitacora')->count(),
            'accionesBitacora' => $accionesBitacora->map(fn ($n) => (int) $n)->all(),
            'ultimosBackups' => array_slice($this->respaldos->listar(), 0, 5),
        ];
    }
}

<?php

/**
 * @file    AuxiliarCursoRepository.php
 *
 * @author  OchoaCesar <cesareduardonick@gmail.com>
 *
 * Consultas de auxiliares y sus asignaciones, agrupadas para evitar N+1.
 *
 * @changelog
 * - [OchoaCesar] Consultas iniciales de auxiliares.
 * - [Equipo T1] Estado derivado de asignaciones activas.
 */

namespace App\Repositories;

use App\Enums\EstadoCuenta;
use App\Models\Rol;
use App\Services\Auxiliar\AccesoAuxiliarService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AuxiliarCursoRepository
{
    /**
     * Todas las cuentas con rol auxiliar, estén o no asignadas a un curso.
     *
     * @return Collection<int, \stdClass>
     */
    public function auxiliares(): Collection
    {
        return DB::table('usuario as u')
            ->join('rol_usuario as ru', 'ru.id_usuario', '=', 'u.id_usuario')
            ->join('rol as r', 'r.id_rol', '=', 'ru.id_rol')
            ->where('r.nombre_rol', Rol::NOMBRE_AUXILIAR)
            // Los auxiliares eliminados (borrado lógico) salen de toda lista.
            ->where('u.estado_cuenta', '!=', EstadoCuenta::Eliminada->value)
            ->orderBy('u.apellido')
            ->orderBy('u.nombre_usuario')
            ->get([
                'u.id_usuario',
                'u.cod_sis',
                'u.nombre_usuario',
                'u.nombre',
                'u.apellido',
                'u.correo',
                'u.carnet',
                'u.tipo_auxiliar',
                'u.puede_crear_auxiliares',
            ]);
    }

    /**
     * Asignaciones a examenes sueltos dentro de los cursos del docente, una fila
     * por (auxiliar, examen). Sirve para mostrar las asignaciones vigentes de la
     * lista junto con las de curso.
     *
     * @param  int  $idDocente  ID del usuario docente (`curso.sis_doc`).
     * @return Collection<int, \stdClass>
     */
    public function asignacionesExamen(int $idDocente): Collection
    {
        return DB::table('auxiliar_examen as ae')
            ->join('examen as e', 'e.id_examen', '=', 'ae.id_examen')
            ->join('examen_curso as ec', 'ec.id_examen', '=', 'e.id_examen')
            ->join('curso as c', 'c.id_curso', '=', 'ec.id_curso')
            ->leftJoin('tipo_examen as t', 't.id_tipo_examen', '=', 'e.tipo_examen')
            ->where('c.sis_doc', $idDocente)
            ->orderBy('e.fecha')
            ->get([
                'ae.id_auxiliar',
                'e.id_examen',
                'e.fecha',
                'e.nombre_examen',
                't.nombre_tipo_examen',
            ]);
    }

    /**
     * Asignaciones activas dentro de los cursos del docente, una fila por curso.
     *
     * @param  int  $idDocente  ID del usuario docente (`curso.sis_doc`).
     * @return Collection<int, \stdClass>
     */
    public function asignacionesActivas(int $idDocente): Collection
    {
        return DB::table('auxiliar_curso as ac')
            ->join('curso as c', 'c.id_curso', '=', 'ac.id_curso')
            ->leftJoin('curso_tipo_gestion as ctg', 'ctg.id_curso', '=', 'c.id_curso')
            ->leftJoin('tipo_gestion as tg', 'tg.id_tipo_gestion', '=', 'ctg.id_tg')
            ->where('c.sis_doc', $idDocente)
            ->where('ac.estado', AccesoAuxiliarService::ESTADO_ACTIVO)
            ->orderBy('c.nombre_curso')
            ->get([
                'ac.id_auxiliar',
                'c.id_curso',
                'c.nombre_curso',
                'tg.nombre_tipo_gestion',
                'ctg.anio',
            ]);
    }
}

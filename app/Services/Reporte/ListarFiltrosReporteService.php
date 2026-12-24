<?php

/**
 * @file    ListarFiltrosReporteService.php
 *
 * @author  Alex Candia <alex.leonar.candia@gmail.com>
 *
 * @updated 2026-11-28
 *
 * Prepara cursos y exámenes para reportes según los roles y los datos disponibles.
 * Agrupa las consultas para evitar una consulta por curso.
 *
 * @changelog
 * - [Alex Candia] Filtros por usuario, datos del reporte y etiquetas de examen.
 * - [Equipo T1] Nombre personalizado para exámenes de tipo «otro».
 */

namespace App\Services\Reporte;

use App\Enums\TipoExamen;
use App\Models\Curso;
use App\Models\Rol;
use App\Models\Usuario;
use App\Services\Curso\ListarCursosDocenteService;
use App\Services\Curso\ListarMateriasConMetricasService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ListarFiltrosReporteService
{
    public const REPORTE_ASISTENCIA = 'asistencia';

    public const REPORTE_HORARIOS = 'horarios';

    public const REPORTE_INGRESOS = 'ingresos';

    private const HORA_INICIO_POR_DEFECTO = '00:00:00';

    private const HORA_FIN_POR_DEFECTO = '23:59:59';

    public function __construct(
        private readonly ListarMateriasConMetricasService $listarMaterias,
        private readonly ListarCursosDocenteService $listarCursosDocente,
    ) {}

    /**
     * Datos listos para los selectores de la vista de reportes.
     *
     * @return array{
     *     opcionesMaterias: array<int, string>,
     *     examenesPorCurso: array<int, list<array{
     *         id: int,
     *         etiqueta: string,
     *         tipo: string,
     *         fecha: ?string,
     *         fecha_formateada: ?string
     *     }>>
     * }
     */
    public function ejecutar(Usuario|int|null $usuario = null, string $reporte = self::REPORTE_ASISTENCIA): array
    {
        if (is_int($usuario)) {
            $usuario = Usuario::query()->find($usuario);
        }

        $roles = $usuario === null
            ? collect()
            : $usuario->roles()->pluck('nombre_rol');
        $idsCursos = $usuario === null
            ? collect()
            : $this->idsCursosDelUsuario($usuario, $roles);

        $examenesPorCurso = $this->examenesPorCurso(
            $idsCursos,
            ($usuario instanceof Usuario && $roles->contains(Rol::NOMBRE_DOCENTE)) ? $usuario : null,
            $reporte,
        );
        $idsCursosConReporte = $idsCursos
            ->filter(fn (int $idCurso): bool => isset($examenesPorCurso[$idCurso]))
            ->values();

        return [
            'opcionesMaterias' => $this->opcionesMaterias(
                $idsCursosConReporte,
                $this->listarCursosDocente->gestionesPorCurso($idsCursosConReporte->all()),
            ),
            'examenesPorCurso' => $examenesPorCurso,
        ];
    }

    /**
     * IDs de los cursos que le corresponden al usuario segun sus roles.
     *
     * @param  Collection<int, string>  $roles
     * @return Collection<int, int>
     */
    private function idsCursosDelUsuario(Usuario $usuario, Collection $roles): Collection
    {
        $ids = collect();

        if ($roles->contains(Rol::NOMBRE_DOCENTE)) {
            $ids = $ids->merge(
                Curso::query()
                    ->where('sis_doc', $usuario->id_usuario)
                    ->pluck('id_curso')
            );
        }

        if ($roles->contains(Rol::NOMBRE_AUXILIAR)) {
            $ids = $ids->merge(
                DB::table('auxiliar_curso')
                    ->where('id_auxiliar', $usuario->id_usuario)
                    ->pluck('id_curso')
            );
        }

        return $ids->map(fn ($id): int => (int) $id)->unique()->values();
    }

    /**
     * Materias en el formato que espera x-ui.select (id => "Curso — Gestion").
     *
     * @param  Collection<int, int>  $idsCursos
     * @param  Collection<int, non-falsy-string|null>  $gestiones
     * @return array<int, string>
     */
    private function opcionesMaterias(Collection $idsCursos, Collection $gestiones): array
    {
        if ($idsCursos->isEmpty()) {
            return [];
        }

        $todas = $this->listarMaterias->ejecutar($idsCursos->all());

        return $todas
            ->mapWithKeys(function (array $fila) use ($gestiones): array {
                $idCurso = (int) $fila['curso']->id_curso;
                $gestion = $gestiones->get($idCurso);
                $etiqueta = $fila['curso']->nombre_curso.($gestion !== null ? ' — '.$gestion : '');

                return [$idCurso => $etiqueta];
            })
            ->all();
    }

    /**
     * Examenes de los cursos del usuario en una sola consulta, agrupados por curso.
     *
     * @param  Collection<int, int>  $idsCursos
     * @param  string  $reporte  Uno de los valores REPORTE_*; define el filtro de datos.
     * @return array<int, list<array{
     *     id: int,
     *     etiqueta: string,
     *     tipo: string,
     *     fecha: ?string,
     *     fecha_formateada: ?string
     * }>>
     */
    private function examenesPorCurso(Collection $idsCursos, ?Usuario $docente, string $reporte): array
    {
        if ($idsCursos->isEmpty()) {
            return [];
        }

        $consulta = DB::table('examen')
            ->join('examen_curso', 'examen_curso.id_examen', '=', 'examen.id_examen')
            ->leftJoin('tipo_examen', 'tipo_examen.id_tipo_examen', '=', 'examen.tipo_examen')
            ->whereIn('examen_curso.id_curso', $idsCursos->all())
            ->when($docente !== null, fn ($query) => $query->where(
                fn ($acceso) => $acceso
                    ->where('examen.creador', $docente->id_usuario)
                    ->orWhereExists(fn ($invitacion) => $invitacion
                        ->select(DB::raw('1'))
                        ->from('invitacion_examen_compartido')
                        ->whereColumn('invitacion_examen_compartido.id_examen', 'examen.id_examen')
                        ->where('invitacion_examen_compartido.id_docente_invitado', $docente->id_usuario)
                        ->where('invitacion_examen_compartido.estado', 'aceptado'))
            ))
            ->when(
                $reporte === self::REPORTE_ASISTENCIA || $reporte === self::REPORTE_HORARIOS,
                fn ($query) => $query
                    ->whereExists(fn ($ingreso) => $ingreso
                        ->select(DB::raw('1'))
                        ->from('registro_asistencia as ingreso')
                        ->whereColumn('ingreso.id_examen', 'examen.id_examen'))
            )
            ->when(
                $reporte === self::REPORTE_INGRESOS,
                fn ($query) => $query->whereExists(fn ($riesgo) => $riesgo
                    ->select(DB::raw('1'))
                    ->from('central_riesgo as riesgo')
                    ->whereColumn('riesgo.id_examen', 'examen.id_examen')
                    ->where(fn ($curso) => $curso
                        ->whereColumn('riesgo.id_curso', 'examen_curso.id_curso')
                        ->orWhere(fn ($legacy) => $legacy
                            ->whereNull('riesgo.id_curso')
                            ->where(fn ($origen) => $origen
                                ->whereExists(fn ($inscripcion) => $inscripcion
                                    ->select(DB::raw('1'))
                                    ->from('estudiante_examen as ee')
                                    ->whereColumn('ee.id_estudiante_examen', 'riesgo.id_estudiante_examen')
                                    ->whereColumn('ee.id_curso', 'examen_curso.id_curso'))
                                ->orWhereNotExists(fn ($otroCurso) => $otroCurso
                                    ->select(DB::raw('1'))
                                    ->from('examen_curso as otro')
                                    ->whereColumn('otro.id_examen', 'examen.id_examen')
                                    ->whereColumn('otro.id_curso', '<>', 'examen_curso.id_curso'))))))
            )
            ->select(
                'examen_curso.id_curso',
                'examen.id_examen',
                'examen.fecha',
                'examen.hora_inicio',
                'examen.duracion',
                'examen.nombre_examen',
                'tipo_examen.nombre_tipo_examen',
            );

        $examenes = $consulta->orderByDesc('examen.fecha')->get();

        if ($reporte === self::REPORTE_ASISTENCIA || $reporte === self::REPORTE_HORARIOS) {
            $ahora = Carbon::now();
            $examenes = $examenes->filter(fn (object $examen): bool => $this->examenFinalizado($examen, $ahora));
        }

        return $examenes
            ->groupBy('id_curso')
            ->map(fn ($examenesDelCurso): array => $examenesDelCurso
                ->map(fn (object $examen): array => [
                    'id' => (int) $examen->id_examen,
                    'etiqueta' => $this->etiquetaExamen($examen),
                    'tipo' => $this->tipoExamen($examen),
                    'fecha' => $examen->fecha,
                    'fecha_formateada' => $this->fechaFormateada($examen),
                ])
                ->values()
                ->all())
            ->all();
    }

    /**
     * Mismo criterio que ListarExamenesCursoService::resolverEstado(): la fecha
     * mas la hora de inicio y la duracion, con 23:59:59 si no hay duracion.
     *
     * @param  object{fecha: ?string, hora_inicio: ?string, duracion: int|string|null}  $examen
     */
    private function examenFinalizado(object $examen, Carbon $ahora): bool
    {
        if ($examen->fecha === null) {
            return false;
        }

        $inicio = Carbon::parse($examen->fecha.' '.($examen->hora_inicio ?? self::HORA_INICIO_POR_DEFECTO));
        $fin = $examen->duracion === null
            ? Carbon::parse($examen->fecha.' '.self::HORA_FIN_POR_DEFECTO)
            : $inicio->copy()->addMinutes((int) $examen->duracion);

        return $ahora->gt($fin);
    }

    /**
     * Etiqueta legible del examen.
     *
     * @param  object{nombre_tipo_examen: ?string, nombre_examen: ?string, fecha: ?string}  $examen
     */
    private function etiquetaExamen(object $examen): string
    {
        return $this->tipoExamen($examen).' — '.($this->fechaFormateada($examen) ?? 'Sin fecha');
    }

    /**
     * Tipo de examen legible para el subtítulo de los reportes.
     *
     * @param  object{nombre_tipo_examen: ?string, nombre_examen: ?string}  $examen
     */
    private function tipoExamen(object $examen): string
    {
        return TipoExamen::etiquetaDe($examen->nombre_tipo_examen, $examen->nombre_examen) ?? 'Sin tipo';
    }

    /**
     * Fecha del examen en dd/mm/aaaa, o null si no tiene fecha.
     *
     * @param  object{fecha: ?string}  $examen
     */
    private function fechaFormateada(object $examen): ?string
    {
        return $examen->fecha === null
            ? null
            : Carbon::parse($examen->fecha)->format('d/m/Y');
    }
}

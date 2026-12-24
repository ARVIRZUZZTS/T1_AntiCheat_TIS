<?php

/**
 * @file    RegistrarCursoService.php
 *
 * @author  Valery D. Ortuno P <valerydariana98@gmail.com>
 *
 * @updated 2026-11-30
 * @updated 2026-12-08
 *
 * Registra un curso y su gestión en una transacción.
 * El bloqueo protege la asignación del identificador y la comprobación de duplicados.
 *
 * @changelog
 * - [Valery D. Ortuno P] Registro, control de duplicados y grupo alfanumérico.
 * - [Diego Tejerina] Materia de catálogo y relación con el docente.
 * - 2026-12-08  [Valery D. Ortuno P]  fix: el duplicado (materia, grupo,
 *   gestión y año) se mide solo entre los cursos del mismo docente.
 */

namespace App\Services\Curso;

use App\Enums\CursoEstado;
use App\Models\Curso;
use App\Models\Materia;
use App\Services\Docente\DocenteMateriaService;
use App\Support\DTO\GestionCursoDTO;
use App\Support\NombreCurso;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class RegistrarCursoService
{
    public function __construct(
        private readonly DocenteMateriaService $docenteMaterias,
    ) {}

    /**
     * Crea el curso activo y lo asocia a su gestión (periodo y año).
     *
     * @param  int  $idMateria  Materia del catálogo elegida.
     * @param  string  $numeroGrupo  Grupo (letras y numeros, ej: 1A).
     * @param  int  $idDocente  id_usuario del docente autenticado.
     * @param  GestionCursoDTO  $gestion  Periodo y año elegidos.
     *
     * @return Curso  Curso creado.
     *
     * @throws RuntimeException  Si no se pudo determinar el docente o la materia.
     * @throws InvalidArgumentException  Si ya existe el curso (materia+grupo+gestión+año).
     *
     * @author Valery D. Ortuno P <valerydariana98@gmail.com>
     * @since  2026-10-24
     */
    public function ejecutar(int $idMateria, string $numeroGrupo, int $idDocente, GestionCursoDTO $gestion): Curso
    {
        if ($idDocente < 1) {
            throw new RuntimeException('No se pudo determinar el docente para crear el curso.');
        }

        return DB::transaction(function () use ($idMateria, $numeroGrupo, $idDocente, $gestion): Curso {
            DB::statement('LOCK TABLE curso IN SHARE ROW EXCLUSIVE MODE');

            $materia = Materia::query()->find($idMateria);
            if ($materia === null) {
                throw new RuntimeException('La materia elegida no existe.');
            }

            // La materia queda ligada al docente (sin tope de materias).
            $this->docenteMaterias->agregar($idDocente, $idMateria);

            if ($this->existe($idMateria, $numeroGrupo, $gestion, $idDocente)) {
                throw new InvalidArgumentException(
                    sprintf('Ya existe un curso de %s grupo %s en esta gestion.', $materia->nombre, $numeroGrupo),
                );
            }

            $curso = new Curso;
            $curso->id_curso = ((int) Curso::query()->max('id_curso')) + 1;
            $curso->nombre_curso = NombreCurso::formatear((string) $materia->nombre, (string) $numeroGrupo);
            $curso->sis_doc = $idDocente;
            $curso->id_materia = $idMateria;
            $curso->numero_grupo = $numeroGrupo;
            $curso->fecha_creacion = Carbon::today()->toDateString();
            $curso->estado = CursoEstado::EnCurso->value;
            $curso->save();

            DB::table('curso_tipo_gestion')->insert([
                'id_curso' => $curso->id_curso,
                'id_tg' => $gestion->idTipoGestion,
                'anio' => $gestion->anio,
            ]);

            return $curso;
        });
    }

    /**
     * Si el docente ya tiene un curso de esa materia y grupo en la misma
     * gestión y año (los cursos de otros docentes no cuentan).
     *
     * @param  int  $idMateria  Materia.
     * @param  int  $numeroGrupo  Grupo.
     * @param  GestionCursoDTO  $gestion  Periodo y año.
     *
     * @return bool  Si el curso ya existe.
     *
     * @author Diego Tejerina <josediegotejerinamolina@gmail.com>
     * @since  2026-11-28
     */
    private function existe(int $idMateria, string $numeroGrupo, GestionCursoDTO $gestion, int $idDocente): bool
    {
        return DB::table('curso as c')
            ->join('curso_tipo_gestion as ctg', 'ctg.id_curso', '=', 'c.id_curso')
            ->where('c.sis_doc', $idDocente)
            ->where('c.id_materia', $idMateria)
            ->where('c.numero_grupo', $numeroGrupo)
            ->where('ctg.id_tg', $gestion->idTipoGestion)
            ->where('ctg.anio', $gestion->anio)
            ->exists();
    }
}

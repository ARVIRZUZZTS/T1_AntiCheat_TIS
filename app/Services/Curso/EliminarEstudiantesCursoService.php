<?php

/**
 * @file    EliminarEstudiantesCursoService.php
 *
 * @author  Valery D. Ortuno P <valerydariana98@gmail.com>
 *
 * @updated 2026-12-08
 *
 * Elimina la lista de estudiantes de un curso activo (HU 34): quita sus
 * inscripciones y habilitaciones del curso, pero los estudiantes se conservan
 * en la base (asi su SIS se reconoce en otros cursos o en incidencias).
 * El historial se comprueba dentro de la transacción con el curso bloqueado.
 *
 * @changelog
 * - 2026-12-08  [Valery D. Ortuno P]  fix: ya no borra de la base a los
 *   estudiantes que quedaban sin curso; solo los quita del curso.
 */

namespace App\Services\Curso;

use App\Enums\CursoEstado;
use App\Models\Curso;
use App\Models\Usuario;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class EliminarEstudiantesCursoService
{
    public const MENSAJE_EXITO = 'Lista de estudiantes eliminada con exito';

    public const MENSAJE_NO_ACTIVO = 'Solo se puede eliminar la lista de un curso activo';

    public const MENSAJE_SIN_ESTUDIANTES = 'El curso no tiene estudiantes cargados';

    public function __construct(
        private readonly ListarCursosEliminarEstudiantesService $listar,
    ) {}

    /**
     * Quita la lista de estudiantes del curso.
     *
     * @param  Usuario  $docente  Docente autenticado (dueño del curso).
     * @param  Curso  $curso  Curso cuya lista se elimina.
     * @return int Cantidad de estudiantes quitados del curso.
     *
     * @throws AuthorizationException Si el curso no es del docente.
     * @throws ValidationException Si el curso no está activo, no tiene
     *                             estudiantes o la lista tiene historial.
     *
     * @author Valery D. Ortuno P <valerydariana98@gmail.com>
     *
     * @since  2026-11-28
     */
    public function ejecutar(Usuario $docente, Curso $curso): int
    {
        Gate::forUser($docente)->authorize('eliminar', $curso);

        return DB::transaction(function () use ($curso): int {
            $bloqueado = Curso::query()->whereKey($curso->getKey())->lockForUpdate()->firstOrFail();
            $idCurso = (int) $bloqueado->id_curso;

            if ($bloqueado->estado !== CursoEstado::EnCurso->value) {
                $this->rechazar(self::MENSAJE_NO_ACTIVO);
            }

            $motivo = $this->listar->motivo($this->listar->estadoCursos([$idCurso])[$idCurso] ?? null);
            if ($motivo !== '') {
                $this->rechazar($motivo);
            }

            DB::table('estudiante_examen_ambiente')
                ->whereIn('id_ee', DB::table('estudiante_examen')->where('id_curso', $idCurso)->select('id_estudiante_examen'))
                ->delete();
            DB::table('estudiante_examen')->where('id_curso', $idCurso)->delete();

            // RETURNING evita una consulta extra para saber a quienes se quito.
            $sis = array_map(
                fn (object $fila): string => (string) $fila->sis_estudiante,
                DB::select('delete from estudiante_curso where id_curso = ? returning sis_estudiante', [$idCurso]),
            );

            if ($sis === []) {
                $this->rechazar(self::MENSAJE_SIN_ESTUDIANTES);
            }

            return count($sis);
        });
    }

    /** @throws ValidationException */
    private function rechazar(string $mensaje): never
    {
        throw ValidationException::withMessages(['curso' => $mensaje]);
    }
}

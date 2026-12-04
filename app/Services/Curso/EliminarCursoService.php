<?php

/**
 * @file    EliminarCursoService.php
 *
 * @author  Alex Candia
 *
 * Elimina un curso y sus vínculos en una transacción con bloqueo.
 * Los exámenes compartidos se conservan; el historial impide la eliminación.
 *
 * @changelog
 * - [Alex Candia] Eliminación transaccional de cursos y vínculos.
 * - [Valery D. Ortuno P] Protección de cursos con historial.
 */

namespace App\Services\Curso;

use App\Models\Curso;
use App\Models\Usuario;
use App\Services\Bitacora\RegistrarBitacoraService;
use App\Services\Examen\EliminarExamenCursoService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EliminarCursoService
{
    /** Mensaje cuando el curso tiene ingresos o incidencias registradas. */
    public const MENSAJE_CON_HISTORIAL = 'No se puede eliminar un curso con ingresos o incidencias registradas. Puedes archivarlo.';

    public function __construct(
        private readonly EliminarExamenCursoService $eliminarExamen,
        private readonly RegistrarBitacoraService $bitacora,
    ) {}

    /**
     * Borra el curso, sus exámenes y todas sus referencias.
     *
     * @param  Usuario  $docente  Docente autenticado que elimina el curso.
     * @param  Curso  $curso  Curso que se quiere eliminar.
     *
     * @throws ModelNotFoundException Si el curso ya no existe.
     * @throws ValidationException Si el curso tiene ingresos o incidencias.
     *
     * @author Alex Candia
     *
     * @since  2026-11-16
     */
    public function ejecutar(Usuario $docente, Curso $curso): void
    {
        $datosCurso = DB::transaction(function () use ($docente, $curso): array {
            $bloqueado = Curso::query()
                ->whereKey($curso->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $idCurso = (int) $bloqueado->id_curso;
            $nombreCurso = (string) ($bloqueado->nombre_curso ?? '');

            if ($this->conHistorial([$idCurso]) !== []) {
                throw ValidationException::withMessages([
                    'curso' => self::MENSAJE_CON_HISTORIAL,
                ]);
            }

            foreach ($bloqueado->examenes()->get() as $examen) {
                $this->eliminarExamen->ejecutar($docente, $examen, $bloqueado, true);
            }

            DB::table('notificacion_docente')
                ->where('id_curso', $idCurso)
                ->delete();

            DB::table('notificacion_auxiliar')
                ->where('id_curso', $idCurso)
                ->delete();

            DB::table('central_riesgo')
                ->where('id_curso', $idCurso)
                ->update(['id_curso' => null]);

            DB::table('estudiante_examen')
                ->where('id_curso', $idCurso)
                ->update(['id_curso' => null]);

            DB::table('examen_curso')
                ->where('id_curso', $idCurso)
                ->delete();

            DB::table('auxiliar_curso')
                ->where('id_curso', $idCurso)
                ->delete();

            DB::table('estudiante_curso')
                ->where('id_curso', $idCurso)
                ->delete();

            DB::table('curso_tipo_gestion')
                ->where('id_curso', $idCurso)
                ->delete();

            DB::table('curso')
                ->where('id_curso', $idCurso)
                ->delete();

            return ['id' => $idCurso, 'nombre' => $nombreCurso];
        });

        // Bitácora fuera de la transacción: la auditoría nunca debe revertir el
        // borrado si falla su escritura (RegistrarBitacoraService ya la aísla).
        $this->bitacora->registrar(
            RegistrarBitacoraService::CURSO_ELIMINADO,
            $docente,
            'curso',
            $datosCurso['id'],
            $datosCurso['nombre'] !== ''
                ? "Curso eliminado: {$datosCurso['nombre']}."
                : 'Curso eliminado.',
        );
    }

    /**
     * De los cursos dados, los que tienen ingresos (registro_asistencia de
     * sus inscripciones) o incidencias (central_riesgo): esos no se pueden
     * eliminar. Dos consultas para toda la lista.
     *
     * @param  list<int>  $idsCursos  Cursos a revisar.
     * @return list<int> Ids de los cursos con historial.
     *
     * @author Valery D. Ortuno P <valerydariana98@gmail.com>
     *
     * @since  2026-11-30
     */
    public function conHistorial(array $idsCursos): array
    {
        if ($idsCursos === []) {
            return [];
        }

        $conIngresos = DB::table('registro_asistencia as ra')
            ->join('estudiante_examen as ee', 'ee.id_estudiante_examen', '=', 'ra.id_estudiante_examen')
            ->whereIn('ee.id_curso', $idsCursos)
            ->distinct()
            ->pluck('ee.id_curso');

        $conIncidencias = DB::table('central_riesgo')
            ->whereIn('id_curso', $idsCursos)
            ->distinct()
            ->pluck('id_curso');

        return $conIngresos->merge($conIncidencias)
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }
}

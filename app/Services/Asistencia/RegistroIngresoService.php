<?php

/**
 * @file    RegistroIngresoService.php
 *
 * @author  Alex Candia <alex.leonar.candia@gmail.com>
 *
 * @updated 2026-11-22
 *
 * Registra, rechaza o permite ingresos desde el monitor en vivo.
 * Los identificadores sin secuencia se calculan dentro de la transacción.
 *
 * @changelog
 * - [Alex Candia] Registro inicial de ingreso.
 * - [T1] Corrección del registro y acciones de rechazo y habilitación.
 * - [Valery D. Ortuno P] Separación de incidencias y soporte de exámenes compartidos.
 */

namespace App\Services\Asistencia;

use App\Enums\EstadoEstudianteExamen;
use App\Models\EstudianteExamen;
use App\Models\RegistroAsistencia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RegistroIngresoService
{
    /**
     * Motivo con el que queda el estudiante rechazado en el control de ingreso.
     *
     * @var string
     */
    public const MOTIVO_RECHAZO = 'Rechazado en el control de ingreso';

    public function __construct(
        private readonly \App\Services\Curso\AsegurarCursoEditableService $editable,
    ) {}

    /**
     * Registra el ingreso de un estudiante habilitado a un examen.
     *
     * @param  string  $sisEstudiante  Código SIS del estudiante.
     * @param  int  $idExamen  Examen al que ingresa.
     * @param  int  $idRegistrador  Usuario que registra el ingreso.
     * @return RegistroAsistencia Fila creada.
     *
     * @throws InvalidArgumentException Si el estudiante no está inscrito, no
     *                                  está habilitado o ya tiene un ingreso.
     */
    public function registrar(
        string $sisEstudiante,
        int $idExamen,
        int $idRegistrador,
        ?int $idDocente = null,
        ?int $idAmbiente = null,
    ): RegistroAsistencia {
        $this->editable->asegurarExamenEditable(\App\Models\Examen::query()->findOrFail($idExamen), 'examen');

        return DB::transaction(function () use ($sisEstudiante, $idExamen, $idRegistrador, $idDocente, $idAmbiente) {
            $inscripcion = $this->obtenerInscripcion($sisEstudiante, $idExamen, $idDocente);

            if ($inscripcion->estado === EstadoEstudianteExamen::Deshabilitado
                && $inscripcion->motivo === self::MOTIVO_RECHAZO) {
                throw new InvalidArgumentException('El estudiante fue rechazado en el control de ingreso.');
            }

            $existe = RegistroAsistencia::query()
                ->where('id_estudiante_examen', $inscripcion->id_estudiante_examen)
                ->lockForUpdate()
                ->exists();

            if ($existe) {
                throw new InvalidArgumentException('El estudiante ya tiene un ingreso registrado en este examen.');
            }

            return RegistroAsistencia::create([
                'id_ingreso' => $this->siguienteId(RegistroAsistencia::class, 'id_ingreso'),
                'hora_ingreso' => now()->format('H:i:s'),
                'id_examen' => $idExamen,
                'id_estudiante' => $sisEstudiante,
                'id_registrador' => $idRegistrador,
                'id_estudiante_examen' => $inscripcion->id_estudiante_examen,
                'id_ambiente' => $idAmbiente,
            ]);
        });
    }

    /**
     * Rechaza el ingreso: deja al estudiante deshabilitado para el examen.
     *
     * No crea fila en `registro_asistencia`: un rechazo no es una asistencia.
     *
     * @param  string  $sisEstudiante  Código SIS del estudiante.
     * @param  int  $idExamen  Examen del ingreso.
     * @param  int  $idRegistrador  Usuario que rechaza.
     * @param  string  $motivo  Motivo con el que queda deshabilitado.
     * @return EstudianteExamen Inscripción actualizada.
     *
     * @throws InvalidArgumentException Si el estudiante no está inscrito.
     */
    public function rechazar(
        string $sisEstudiante,
        int $idExamen,
        int $idRegistrador,
        string $motivo = self::MOTIVO_RECHAZO,
        ?int $idDocente = null,
    ): EstudianteExamen {
        return $this->cambiarEstado($sisEstudiante, $idExamen, EstadoEstudianteExamen::Deshabilitado, $motivo, $idRegistrador, $idDocente);
    }

    /**
     * Permite el ingreso: habilita al estudiante para el examen.
     *
     * @param  string  $sisEstudiante  Código SIS del estudiante.
     * @param  int  $idExamen  Examen del ingreso.
     * @param  int  $idRegistrador  Usuario que habilita.
     * @return EstudianteExamen Inscripción actualizada.
     *
     * @throws InvalidArgumentException Si el estudiante no está inscrito.
     */
    public function permitir(
        string $sisEstudiante,
        int $idExamen,
        int $idRegistrador,
        ?int $idDocente = null,
    ): EstudianteExamen {
        return $this->cambiarEstado($sisEstudiante, $idExamen, EstadoEstudianteExamen::Habilitado, null, $idRegistrador, $idDocente);
    }

    /**
     * Aplica un cambio de habilitación sobre la inscripción del estudiante.
     *
     * @param  string  $sisEstudiante  Código SIS del estudiante.
     * @param  int  $idExamen  Examen del ingreso.
     * @param  EstadoEstudianteExamen  $estado  Estado destino.
     * @param  ?string  $motivo  Motivo (null al habilitar).
     * @param  int  $idRegistrador  Usuario que hace el cambio.
     * @return EstudianteExamen Inscripción actualizada.
     *
     * @throws InvalidArgumentException Si el estudiante no está inscrito.
     */
    private function cambiarEstado(
        string $sisEstudiante,
        int $idExamen,
        EstadoEstudianteExamen $estado,
        ?string $motivo,
        int $idRegistrador,
        ?int $idDocente,
    ): EstudianteExamen {
        $this->editable->asegurarExamenEditable(\App\Models\Examen::query()->findOrFail($idExamen), 'examen');

        return DB::transaction(function () use ($sisEstudiante, $idExamen, $estado, $motivo, $idRegistrador, $idDocente) {
            $inscripcion = $this->obtenerInscripcion($sisEstudiante, $idExamen, $idDocente);

            // Habilitar a alguien ya habilitado es no-op; deshabilitar siempre
            // reescribe (puede traer un motivo nuevo).
            if ($inscripcion->estado === $estado && $estado === EstadoEstudianteExamen::Habilitado) {
                return $inscripcion;
            }

            $inscripcion->estado = $estado;
            $inscripcion->motivo = $estado === EstadoEstudianteExamen::Habilitado ? null : $motivo;
            $inscripcion->modificado_por = $idRegistrador;
            $inscripcion->fecha_modificacion = now();
            $inscripcion->save();

            return $inscripcion->refresh();
        });
    }

    /**
     * Inscripción del estudiante en el examen (bloqueada para evitar carreras).
     *
     * @param  string  $sisEstudiante  Código SIS del estudiante.
     * @param  int  $idExamen  Examen del ingreso.
     * @return EstudianteExamen Inscripción existente.
     *
     * @throws InvalidArgumentException Si el estudiante no está inscrito.
     */
    private function obtenerInscripcion(
        string $sisEstudiante,
        int $idExamen,
        ?int $idDocente = null,
    ): EstudianteExamen {
        // En un examen compartido el control es de aula (HU 132): vale la
        // inscripcion del estudiante en cualquier curso del examen. Si esta en
        // dos, se prefiere la del docente que registra.
        $inscripcion = EstudianteExamen::query()
            ->where('sis_estudiante', $sisEstudiante)
            ->where('id_examen', $idExamen)
            ->when($idDocente !== null, fn ($query) => $query->orderByRaw(
                'case when exists (select 1 from configuracion_examen_docente ced'
                .' where ced.id_configuracion_examen = estudiante_examen.id_configuracion_examen'
                .' and ced.id_docente = ?) then 0 else 1 end',
                [$idDocente],
            ))
            ->orderBy('id_estudiante_examen')
            ->lockForUpdate()
            ->first();

        if ($inscripcion === null) {
            throw new InvalidArgumentException('El estudiante no está inscrito en este examen.');
        }

        return $inscripcion;
    }

    /**
     * Siguiente id entero de una tabla sin secuencia (max + 1).
     *
     * @param  class-string<Model>  $modelo  Modelo destino.
     * @param  string  $columna  Columna PK.
     * @return int Siguiente id disponible.
     */
    private function siguienteId(string $modelo, string $columna): int
    {
        $tabla = (new $modelo)->getTable();
        DB::statement("LOCK TABLE {$tabla} IN EXCLUSIVE MODE");

        return ((int) $modelo::query()->max($columna)) + 1;
    }
}

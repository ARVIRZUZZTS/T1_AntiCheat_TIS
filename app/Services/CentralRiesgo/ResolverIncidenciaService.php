<?php

/**
 * @file    ResolverIncidenciaService.php
 *
 * @author  Diego Tejerina <josediegotejerinamolina@gmail.com>
 *
 * @updated 2026-10-26
 *
 * @description Confirma o descarta incidencias pendientes (sospechosas) dentro de una transacción.
 *
 * @changelog
 * - [Diego Tejerina] Resolución de incidencias sin duplicados.
 * - [David E. Chavez T.] Avisos al confirmar una incidencia.
 * - [Valery D. Ortuno P] Estado de revisión derivado del tipo de infracción.
 */

namespace App\Services\CentralRiesgo;

use App\Enums\TipoInfraccion;
use App\Models\CentralRiesgo;
use App\Models\Usuario;
use App\Services\Curso\AsegurarCursoEditableService;
use App\Services\Notificacion\NotificacionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class ResolverIncidenciaService
{
    public function __construct(
        private readonly AsegurarCursoEditableService $editable,
        private readonly \App\Services\Bitacora\RegistrarBitacoraService $bitacora,
    ) {}
    /**
     * @param  int  $idIncidencia  Identificador de una incidencia existente.
     * @param  Usuario  $docente  Usuario autenticado que realiza la revisión.
     * @return CentralRiesgo La misma incidencia, confirmada, sin insertar otra fila.
     *
     * @throws ModelNotFoundException Si la incidencia no existe.
     * @throws AuthorizationException Si el docente no está autorizado.
     * @throws InvalidArgumentException Si ya no está pendiente.
     */
    public function confirmar(int $idIncidencia, Usuario $docente): CentralRiesgo
    {
        $incidencia = DB::transaction(function () use ($idIncidencia, $docente): CentralRiesgo {
            $incidencia = $this->obtenerPendiente($idIncidencia, $docente);
            // Tramposo equivale a confirmado: la central de riesgos lista por
            // tipo de infracción, así que el caso pasa de sospechoso a tramposo.
            $incidencia->tipo_infraccion = TipoInfraccion::Tramposo;
            $incidencia->save();

            // HU 6 · T1: confirmar es el momento en que el caso del auxiliar
            // ingresa efectivamente a la central de riesgos, así que recién ahí
            // se avisa a cada docente con materia activa del estudiante; el
            // aviso se fuerza desde la confirmación.
            app(NotificacionService::class)->notificarCentralRiesgo($incidencia, porConfirmacion: true);

            return $incidencia;
        });

        // El caso pasa de pendientes a confirmadas; renueva lista y detalle,
        // incluida la URL de evidencia que se muestra en ambas vistas.
        CacheCentralRiesgo::invalidar();

        // Bitácora (fuera de la transacción). Confirmar el caso lo da por
        // tramposo y, con eso, ingresa al estudiante a la central de riesgos:
        // se registran ambos hechos.
        $estudiante = $incidencia->estudiante;
        $nombre = $estudiante !== null
            ? trim(((string) $estudiante->nombre_estudiante).' '.((string) $estudiante->apellido_estudiante))
            : (string) $incidencia->sis_estudiante;

        $this->bitacora->registrar(
            \App\Services\Bitacora\RegistrarBitacoraService::INCIDENCIA_CONFIRMADA,
            $docente,
            'incidencia',
            $incidencia->id_registro,
            "Incidencia #{$incidencia->id_registro} confirmada: {$nombre} (SIS {$incidencia->sis_estudiante}).",
        );

        $this->bitacora->registrar(
            \App\Services\Bitacora\RegistrarBitacoraService::ESTUDIANTE_CENTRAL_RIESGO,
            $docente,
            'estudiante',
            $incidencia->sis_estudiante,
            "Estudiante ingresado a la central de riesgo: {$nombre} (SIS {$incidencia->sis_estudiante}).",
        );

        return $incidencia;
    }

    /**
     * @param  int  $idIncidencia  Identificador de la incidencia a descartar.
     * @param  Usuario  $docente  Usuario autenticado que realiza la revisión.
     *
     * @throws ModelNotFoundException Si la incidencia no existe.
     * @throws AuthorizationException Si el docente no está autorizado.
     * @throws InvalidArgumentException Si ya no está pendiente.
     */
    public function rechazar(int $idIncidencia, Usuario $docente): void
    {
        DB::transaction(function () use ($idIncidencia, $docente): void {
            $incidencia = $this->obtenerPendiente($idIncidencia, $docente);

            // La FK impide descartar la incidencia mientras tenga avisos asociados.
            DB::table('notificacion_docente')->where('id_central_riesgo', $idIncidencia)->delete();
            $incidencia->delete();
        });

        CacheCentralRiesgo::invalidar();
    }

    /** La fila bloqueada evita que confirmar y rechazar resuelvan simultáneamente el mismo caso. */
    private function obtenerPendiente(int $idIncidencia, Usuario $docente): CentralRiesgo
    {
        $incidencia = CentralRiesgo::query()->lockForUpdate()->findOrFail($idIncidencia);
        Gate::forUser($docente)->authorize('resolver', $incidencia);

        $incidencia->loadMissing('examen.cursos');
        if ($incidencia->examen !== null) {
            $this->editable->asegurarExamenEditable($incidencia->examen, 'incidencia');
        }

        if ($incidencia->tipo_infraccion !== TipoInfraccion::Sospechoso) {
            throw new InvalidArgumentException('Solo se pueden resolver incidencias pendientes de revisión.');
        }

        return $incidencia;
    }
}

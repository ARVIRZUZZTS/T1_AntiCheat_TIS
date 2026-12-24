<?php
/**
 * @file    RegistroIncidenciaDTO.php
 *
 * @author  Valery D. Ortuno P <valerydariana98@gmail.com>
 *
 * @updated 2026-11-07
 *
 * Datos de incidencia recibidos de los modales del monitor, con múltiples motivos.
 *
 * @changelog
 * - [Valery D. Ortuno P] Datos de registro y selección de varios motivos (HU 5).
 */

namespace App\Support\DTO;

readonly class RegistroIncidenciaDTO
{
    /** Origen: registro del ingreso al examen. */
    public const ORIGEN_INGRESO = 'ingreso';

    /** Origen: durante el examen (vista Monitor). */
    public const ORIGEN_MONITOR = 'monitor';

    public function __construct(
        public string $sis,
        public int $idExamen,
        public string $origen,
        /** @var list<string> */
        public array $motivos,
        public ?string $detalle = null,
        public ?string $nombre = null,
        public ?string $apellido = null,
    ) {}
}

<?php

/**
 * @file    DatosNuevoAuxiliar.php
 *
 * @author  Diego Tejerina <josediegotejerinamolina@gmail.com>
 *
 * @created 2026-11-27
 *
 * @description
 * Datos ya normalizados para dar de alta un auxiliar. El `tipoAuxiliar` decide
 * si lleva código SIS: 'UMSS' lo exige (identidad y unicidad), 'externo' no. El
 * carnet (cédula) es opcional para todos y es el documento que alimenta la
 * contraseña. El alta nunca otorga el permiso de coordinador: eso va después en
 * las asignaciones.
 *
 * @changelog
 * - 2026-11-27  [Diego Tejerina]  feat: creación inicial (alta de auxiliar).
 * - 2026-11-29  [Diego Tejerina]  refactor: se quita `puedeCrearAuxiliares`; el
 *   permiso de coordinador ya no se pide ni se otorga al crear (va en asignar).
 *
 * @see  App\Services\Auxiliar\CrearAuxiliarService
 */

namespace App\Support\DTO;

final readonly class DatosNuevoAuxiliar
{
    public const TIPO_UMSS = 'UMSS';

    public const TIPO_EXTERNO = 'externo';

    /**
     * @param  string  $nombre               Nombre(s) del auxiliar.
     * @param  string  $apellido             Apellido(s) del auxiliar.
     * @param  string  $tipoAuxiliar         'UMSS' o 'externo'.
     * @param  string  $codSis               Código SIS (solo tipo UMSS); vacío en externo.
     * @param  string  $carnet               Carnet/CI opcional (cualquier tipo); puede ir vacío.
     * @param  string  $correo               Correo del auxiliar (su usuario de acceso).
     */
    public function __construct(
        public string $nombre,
        public string $apellido,
        public string $tipoAuxiliar,
        public string $codSis,
        public string $carnet,
        public string $correo,
    ) {
    }

    /** Si el auxiliar es de la UMSS (tiene código SIS). */
    public function esUmss(): bool
    {
        return $this->tipoAuxiliar === self::TIPO_UMSS;
    }

    /**
     * Documento que alimenta la contraseña: el carnet (cédula) para cualquier
     * tipo, o cadena vacía si no se ingresó (entonces la contraseña es aleatoria).
     */
    public function documento(): string
    {
        return $this->carnet;
    }
}

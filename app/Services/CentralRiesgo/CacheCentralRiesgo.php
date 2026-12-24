<?php

/**
 * @file    CacheCentralRiesgo.php
 *
 * @author  Valery D. Ortuno P. <valerydariana98@gmail.com>
 *
 * Caché de listas y detalles de riesgo, invalidada por versión al cambiar incidencias.
 * Los TTL sirven de respaldo para escrituras que no pasen por Eloquent.
 *
 * @changelog
 * - [Valery D. Ortuno P] Caché con invalidación por versión.
 */

namespace App\Services\CentralRiesgo;

use Illuminate\Support\Facades\Cache;

class CacheCentralRiesgo
{
    /** Clave de la versión vigente. */
    private const CLAVE_VERSION = 'central-riesgo:version';

    /** TTL de la lista, en segundos (red de seguridad). */
    private const TTL_LISTA = 300;

    /** TTL del detalle, en segundos (red de seguridad). */
    private const TTL_DETALLE = 600;

    /** Versión vigente: cambia cada vez que se escribe una incidencia. */
    public static function version(): int
    {
        return (int) Cache::get(self::CLAVE_VERSION, 1);
    }

    /** Invalida la lista y los detalles ya cacheados. */
    public static function invalidar(): void
    {
        Cache::forever(self::CLAVE_VERSION, self::version() + 1);
    }

    /**
     * Clave de la lista para el usuario, el alcance, la búsqueda y el orden
     * vigentes (la página se corta después, así que no forma parte de la clave).
     */
    public static function claveLista(int $usuario, string $alcance, ?string $busqueda, bool $ordenAlfabetico): string
    {
        return sprintf(
            'central-riesgo:lista:v%d:%d:%s:%s:%d',
            self::version(),
            $usuario,
            $alcance,
            (string) $busqueda,
            $ordenAlfabetico ? 1 : 0,
        );
    }

    /** Clave del detalle de una incidencia. */
    public static function claveDetalle(int $idRegistro): string
    {
        return sprintf('central-riesgo:detalle:v%d:%d', self::version(), $idRegistro);
    }

    public static function ttlLista(): int
    {
        return self::TTL_LISTA;
    }

    public static function ttlDetalle(): int
    {
        return self::TTL_DETALLE;
    }
}

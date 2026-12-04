<?php

/**
 * @file    MotivosIncidencia.php
 *
 * @author  Valery D. Ortuno P <valerydariana98@gmail.com>
 *
 * Centraliza la lectura y el registro de motivos múltiples por incidencia.
 *
 * @changelog
 * - [Valery D. Ortuno P] Almacenamiento y consulta de motivos múltiples.
 */

namespace App\Services\CentralRiesgo;

use App\Enums\Motivo;
use Illuminate\Contracts\Database\Query\Builder as ContratoBuilder;
use Illuminate\Support\Facades\DB;

class MotivosIncidencia
{
    /** Tabla de los motivos de cada incidencia. */
    public const TABLA = 'central_riesgo_motivo';

    /**
     * Guarda los motivos de una incidencia, sin repetir.
     *
     * @param  int  $idRegistro  Incidencia (`central_riesgo.id_registro`).
     * @param  list<Motivo>  $motivos  Motivos ya validados.
     */
    public static function guardar(int $idRegistro, array $motivos): void
    {
        DB::table(self::TABLA)->insert(array_map(
            fn (Motivo $motivo): array => ['id_registro' => $idRegistro, 'motivo' => $motivo->value],
            Motivo::lista($motivos),
        ));

        // La incidencia se guardó antes que sus motivos: si alguien cacheó la
        // central entre medio, la vería sin ellos.
        CacheCentralRiesgo::invalidar();
    }

    /**
     * Agrega a la consulta los motivos de cada incidencia, separados por
     * comas, en la columna `$alias`. La consulta tiene que tener
     * `central_riesgo` sin alias.
     *
     * @param  ContratoBuilder  $query  Consulta de `central_riesgo`.
     * @param  string  $alias  Columna en la que llegan los motivos.
     */
    public static function seleccionar(ContratoBuilder $query, string $alias = 'motivos'): ContratoBuilder
    {
        // string_agg en PostgreSQL, group_concat en SQLite (las pruebas).
        $agregado = DB::getDriverName() === 'pgsql'
            ? "string_agg(m.motivo::text, ',')"
            : "group_concat(m.motivo, ',')";

        return $query->selectRaw(
            "(select {$agregado} from ".self::TABLA.' as m'
            .' where m.id_registro = central_riesgo.id_registro) as '.$alias
        );
    }
}

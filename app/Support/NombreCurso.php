<?php

/**
 * @file    NombreCurso.php
 *
 * @author  Valery D. Ortuno P <valerydariana98@gmail.com>
 *
 * Formatea y separa materia y grupo; conserva los nombres heredados sin grupo.
 *
 * @changelog
 * - [Valery D. Ortuno P] Utilidad de nombres de curso.
 */

namespace App\Support;

use Illuminate\Support\Str;

final class NombreCurso
{
    private const SEPARADOR = ' - Grupo ';

    public static function formatear(string $materia, string $grupo): string
    {
        return $materia.self::SEPARADOR.$grupo;
    }

    /**
     * Materia del curso: "Calculo I - Grupo 2" -> "Calculo I".
     *
     * @param  string  $nombreCurso  Nombre completo del curso.
     * @return string La materia, o el nombre entero si no trae grupo.
     *
     * @author Valery D. Ortuno P <valerydariana98@gmail.com>
     *
     * @since  2026-10-24
     */
    public static function materia(string $nombreCurso): string
    {
        $posicion = mb_strrpos($nombreCurso, self::SEPARADOR);

        return $posicion === false ? $nombreCurso : mb_substr($nombreCurso, 0, $posicion);
    }

    /**
     * Grupo del curso: "Calculo I - Grupo 2" -> "2".
     *
     * @param  string  $nombreCurso  Nombre completo del curso.
     * @return ?string El grupo, o null si el nombre no trae grupo.
     *
     * @author Valery D. Ortuno P <valerydariana98@gmail.com>
     *
     * @since  2026-10-24
     */
    public static function grupo(string $nombreCurso): ?string
    {
        $posicion = mb_strrpos($nombreCurso, self::SEPARADOR);

        return $posicion === false
            ? null
            : mb_substr($nombreCurso, $posicion + mb_strlen(self::SEPARADOR));
    }

    public static function conGestion(string $nombreCurso, ?string $tipoGestion, int|string|null $anio): string
    {
        $tipo = $tipoGestion !== null ? trim($tipoGestion) : '';
        $periodo = $anio !== null ? trim((string) $anio) : '';

        if ($tipo === '' || $periodo === '') {
            return $nombreCurso;
        }

        return $nombreCurso.' - '.Str::ucfirst($tipo).' '.$periodo;
    }
}

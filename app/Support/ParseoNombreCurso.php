<?php

/**
 * @file    ParseoNombreCurso.php
 *
 * @author  Diego Tejerina <josediegotejerinamolina@gmail.com>
 *
 * Separa materia y grupo en nombres heredados; devuelve grupo null si no lo reconoce.
 *
 * @changelog
 * - [Diego Tejerina] Interpretación de nombres de curso heredados.
 */

namespace App\Support;

final class ParseoNombreCurso
{
    /** Patrones de grupo al final del nombre, del más específico al más general. */
    private const PATRONES = [
        '/\s*[-–—]?\s*grupo\s*0*([0-9]{1,2})\s*$/iu',
        '/\s*[-–—]?\s*gr?\s*0*([0-9]{1,2})\s*$/iu',
        '/\s*[-–—]\s*0*([0-9]{1,2})\s*$/u',
    ];

    /**
     * Separa el nombre en materia y número de grupo.
     *
     * @param  string  $nombreCurso  Nombre libre del curso.
     *
     * @return array{materia: string, grupo: ?int}  Materia (texto) y grupo (1-10) o null.
     */
    public static function interpretar(string $nombreCurso): array
    {
        $nombre = trim($nombreCurso);

        foreach (self::PATRONES as $patron) {
            if (preg_match($patron, $nombre, $coincidencia) === 1) {
                $grupo = (int) $coincidencia[1];
                $materia = trim((string) preg_replace($patron, '', $nombre));
                // La materia no puede quedar vacía (p. ej. un nombre que es solo "Grupo 2").
                if ($materia !== '' && $grupo >= 1 && $grupo <= 10) {
                    return ['materia' => $materia, 'grupo' => $grupo];
                }
            }
        }

        return ['materia' => $nombre, 'grupo' => null];
    }
}

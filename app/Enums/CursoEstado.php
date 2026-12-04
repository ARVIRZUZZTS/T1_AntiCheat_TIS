<?php

/**
 * @file    CursoEstado.php
 *
 * @author  David E. Chavez T. <virzuzz12345@gmail.com>
 *
 * @updated 2026-11-20
 *
 * Estados de curso compatibles con PostgreSQL; archivado implica solo lectura.
 *
 * @changelog
 * - [David E. Chavez T.] Estados iniciales.
 * - [Equipo T1] Estado archivado.
 */

namespace App\Enums;

enum CursoEstado: string
{
    case EnCurso = 'EnCurso';
    case Finalizo = 'Finalizo';
    case Archivado = 'Archivado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::EnCurso => 'En curso',
            self::Finalizo => 'Finalizó',
            self::Archivado => 'Archivado',
        };
    }
}

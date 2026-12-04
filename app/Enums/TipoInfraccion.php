<?php

/**
 * @file    TipoInfraccion.php
 *
 * @author  Diego Tejerina <josediegotejerinamolina@gmail.com>
 *
 * @updated 2026-10-26
 *
 * Tipos de infracción y su estado de revisión; los valores coinciden con PostgreSQL.
 *
 * @changelog
 * - [T1] Enum inicial.
 * - [Valery D. Ortuno P] Valores y estado de revisión.
 * - [Alex Candia] Corrección de valores admitidos.
 */

namespace App\Enums;

enum TipoInfraccion: string
{
    case Tramposo = 'tramposo';
    case Sospechoso = 'sospechoso';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Tramposo => 'Tramposo',
            self::Sospechoso => 'Sospechoso',
        };
    }

    /**
     * Estado de revisión que representa el tipo: un tramposo es un caso
     * confirmado y un sospechoso uno pendiente de revisión.
     *
     * @return string 'Confirmado' o 'Pendiente'.
     */
    public function estado(): string
    {
        return match ($this) {
            self::Tramposo => 'Confirmado',
            self::Sospechoso => 'Pendiente',
        };
    }
}

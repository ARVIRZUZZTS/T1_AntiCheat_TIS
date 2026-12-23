<?php

/**
 * @file    EvidenciaImagen.php
 *
 * Utilidades para validar y decodificar imagenes de evidencia.
 */

namespace App\Support;

/**
 * Reglas y utilidades para la evidencia fotografica de incidencias.
 */
final class EvidenciaImagen
{
    /** Mimes de imagen aceptados como evidencia. */
    public const MIMES_PERMITIDOS = ['image/jpeg', 'image/png', 'image/webp'];

    /**
     * Normaliza el mime y lo devuelve solo si es una imagen permitida.
     */
    public static function normalizarMime(?string $mime): ?string
    {
        $normalizado = strtolower(trim((string) $mime));

        return in_array($normalizado, self::MIMES_PERMITIDOS, true) ? $normalizado : null;
    }

    /**
     * Indica si el mime corresponde a una imagen permitida.
     */
    public static function esMimePermitido(?string $mime): bool
    {
        return self::normalizarMime($mime) !== null;
    }

    /**
     * Decodifica el base64 que PostgreSQL devuelve con saltos de linea.
     */
    public static function decodificarBase64Postgres(string $contenidoBase64): string|false
    {
        $limpio = preg_replace('/\s+/', '', $contenidoBase64);

        if (! is_string($limpio)) {
            return false;
        }

        return base64_decode($limpio, true);
    }
}

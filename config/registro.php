<?php

/**
 * @file    registro.php
 *
 * @author  Diego Tejerina <josediegotejerinamolina@gmail.com>
 *
 * Dominios y correos elegibles para verificación automática de docentes (HU 27).
 * Las listas de entorno se normalizan antes de entregarlas.
 *
 * @changelog
 * - [Diego Tejerina] Configuración de verificación institucional.
 */

/**
 * Convierte una lista separada por comas en un arreglo limpio.
 *
 * @param  string|null  $lista  Valor crudo de `.env`.
 * @return list<string>  Elementos en minusculas, sin espacios ni vacios.
 */
$listaLimpia = static function (?string $lista): array {
    $elementos = array_map(
        static fn (string $elemento): string => mb_strtolower(trim($elemento)),
        explode(',', (string) $lista),
    );

    return array_values(array_filter($elementos, static fn (string $elemento): bool => $elemento !== ''));
};

return [

    // Dominios con activación mediante enlace de confirmación.

    'dominios_institucionales' => $listaLimpia(env('REGISTRO_DOMINIOS_INSTITUCIONALES')),

    // Correos adicionales tratados como institucionales para pruebas.

    'correos_prueba' => $listaLimpia(env('REGISTRO_CORREOS_PRUEBA')),

];

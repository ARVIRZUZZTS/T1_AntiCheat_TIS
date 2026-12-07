<?php

/**
 * @file    TipoExamen.php
 *
 * @author  Alex Candia <alex.leonar.candia@gmail.com>
 *
 * @updated 2026-11-28
 *
 * Tipos y etiquetas de examen; sus valores coinciden con el catálogo.
 * El modelo homónimo representa la tabla Eloquent.
 *
 * @changelog
 * - [Alex Candia] Tipos y etiquetas de examen.
 * - [Valery D. Ortuno P] Alineación con el catálogo.
 */

namespace App\Enums;

enum TipoExamen: string
{
    case ExamenPrimerParcial = 'examen primer parcial';

    case ExamenSegundoParcial = 'examen segundo parcial';

    case ExamenFinal = 'examen final';

    case SegundaInstancia = 'segunda instancia';

    case ExamenDeMesa = 'examen de mesa';

    case Otro = 'otro';

    /**
     * Nombre del tipo tal como se lo muestra a la persona usuaria: el valor de
     * la base con mayúscula inicial.
     */
    public function etiqueta(): string
    {
        return match ($this) {
            self::ExamenPrimerParcial => 'Examen primer parcial',
            self::ExamenSegundoParcial => 'Examen segundo parcial',
            self::ExamenFinal => 'Examen final',
            self::SegundaInstancia => 'Segunda instancia',
            self::ExamenDeMesa => 'Examen de mesa',
            self::Otro => 'Otro',
        };
    }

    /**
     * Nombre a mostrar para el tipo guardado en la base. Si el valor no está en
     * el enum se devuelve tal cual: la base manda y la pantalla nunca se queda
     * sin nombre de tipo.
     *
     * @param  ?string  $valor  Valor de `nombre_tipo_examen` (o null si el
     *                          examen no tiene tipo).
     * @param  ?string  $nombre  Nombre libre guardado en `examen.nombre_examen`;
     *                           gana cuando el tipo es `otro`.
     * @return ?string Nombre legible, o null si no hay tipo.
     */
    public static function etiquetaDe(?string $valor, ?string $nombre = null): ?string
    {
        if ($nombre !== null && trim($nombre) !== '') {
            return trim($nombre);
        }

        if ($valor === null) {
            return null;
        }

        return self::tryFrom($valor)?->etiqueta() ?? $valor;
    }

    /**
     * Opciones del selector de tipo de examen, en el formato que espera
     * `x-ui.select` (valor => etiqueta): se envía el texto de la base y se
     * muestra su versión legible.
     *
     * @return array<string, string>
     */
    public static function opciones(): array
    {
        $opciones = [];

        foreach (self::cases() as $tipo) {
            $opciones[$tipo->value] = $tipo->etiqueta();
        }

        return $opciones;
    }
}

<?php

namespace App\Support\DTO;

/**
 * @file    CargarListaPrevia.php
 *
 * @author  Equipo T1
 *
 * Previsualización de estudiantes nuevos y repetidos antes de cargar una lista (HU 25).
 *
 * @changelog
 * - [OchoaCesar] Resultado de la previsualización.
 */
final class CargarListaPrevia
{
    /**
     * @param  int  $nuevos  Códigos SIS del archivo aún no inscritos en el curso.
     * @param  int  $repetidos  Códigos SIS del archivo ya inscritos en el curso.
     */
    public function __construct(
        public readonly int $nuevos,
        public readonly int $repetidos,
    ) {}
}

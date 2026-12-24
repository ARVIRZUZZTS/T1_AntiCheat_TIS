<?php

namespace App\Support\DTO;

/**
 * @file    CargarListaEstudiantesResultado.php
 *
 * @author  Equipo T1
 *
 * @updated 2026-11-24
 *
 * Resumen de la carga de una lista de estudiantes a un curso.
 *
 * @changelog
 * - [Equipo T1] Resultado de carga y estados de habilitación.
 * - [OchoaCesar] Adición de estudiantes sin reemplazar los existentes.
 */
final class CargarListaEstudiantesResultado
{
    /**
     * @param  int  $totalFilas  Filas de datos leídas (excluye el encabezado).
     * @param  int  $estudiantesNuevos  Estudiantes creados en `estudiante`.
     * @param  int  $inscripcionesNuevas  Filas insertadas en `estudiante_curso`.
     * @param  int  $yaInscritos  Saltados por ya estar inscritos en el curso.
     * @param  int  $tramposos  Estudiantes que aparecen en la central de riesgos como tramposos.
     * @param  int  $estudianteExamenesCreados  Filas creadas en `estudiante_examen`.
     * @param  int  $habilitados  Estudiantes inscritos sin antecedentes (habilitados).
     * @param  int  $deshabilitados  Estudiantes inscritos reportados como tramposos (deshabilitados).
     * @param  list<string>  $sisDuplicadosEnArchivo  SIS repetidos dentro del archivo.
     * @param  list<string>  $sisInvalidos  Filas omitidas por SIS inválido.
     */
    public function __construct(
        public readonly int $totalFilas,
        public readonly int $estudiantesNuevos,
        public readonly int $inscripcionesNuevas,
        public readonly int $yaInscritos,
        public readonly int $tramposos,
        public readonly int $estudianteExamenesCreados,
        public readonly int $habilitados = 0,
        public readonly int $deshabilitados = 0,
        public readonly array $sisDuplicadosEnArchivo = [],
        public readonly array $sisInvalidos = [],
    ) {}
}

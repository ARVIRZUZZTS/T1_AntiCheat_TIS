<?php

/**
 * @file    ExportarReporteHorarioIngresoService.php
 *
 * @author  Alex Candia <alex.leonar.candia@gmail.com>
 *
 * @created 2026-10-23
 *
 * @description Convierte el reporte de horarios de ingreso en un libro .xlsx
 * con hoja Resumen y hoja Detalle, y arma el nombre del archivo con la materia
 * y la fecha del examen.
 */

namespace App\Services\Reporte;

use Illuminate\Support\Str;

class ExportarReporteHorarioIngresoService
{
    public function __construct(
        private readonly GenerarXlsxService $generarXlsx,
    ) {}

    /**
     * @param  array{
     *     materia: array{id: int, nombre: string},
     *     examen: array{id: int, tipo: string, fecha: ?string, fecha_formateada: ?string, hora_inicio: ?string, duracion: ?int},
     *     aulas: list<array{id: int, nombre: string}>,
     *     filtros: array{id_aula: ?int, hora_desde: ?string, hora_hasta: ?string},
     *     resumen: array{total: int, primer_ingreso: ?string, ultimo_ingreso: ?string},
     *     estudiantes: list<array{sis: string, nombres: string, apellidos: string, aula: string, hora_ingreso: ?string, fecha_ingreso: ?string}>,
     *     sin_datos: bool
     * }  $reporte
     * @return array{nombre: string, contenido: string}
     */
    public function ejecutar(array $reporte): array
    {
        $detalle = [
            ['Nombres', 'Apellidos', 'Codigo SIS', 'Aula', 'Hora de ingreso'],
        ];

        foreach ($reporte['estudiantes'] as $estudiante) {
            $detalle[] = [
                $estudiante['nombres'],
                $estudiante['apellidos'],
                $estudiante['sis'],
                $estudiante['aula'],
                $estudiante['hora_ingreso'] ?? '-',
            ];
        }

        return [
            'nombre' => $this->nombreArchivo($reporte),
            'contenido' => $this->generarXlsx->generar([
                ['nombre' => 'Detalle', 'filas' => $detalle],
            ]),
        ];
    }

    /**
     * @param  array{materia: array{nombre: string}, examen: array{fecha: ?string}}  $reporte
     */
    private function nombreArchivo(array $reporte): string
    {
        $materia = Str::slug($reporte['materia']['nombre']);
        $fecha = $reporte['examen']['fecha'] ?? 'sin-fecha';

        return 'reporte-horarios-'.$materia.'-'.$fecha.'.xlsx';
    }
}

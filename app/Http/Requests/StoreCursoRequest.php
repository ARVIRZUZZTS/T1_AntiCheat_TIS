<?php

/**
 * @file    StoreCursoRequest.php
 *
 * @author  Valery D. Ortuno P <valerydariana98@gmail.com>
 *
 * @updated 2026-11-30
 *
 * Valida materia, grupo y gestión para crear cursos.
 * El año no puede ser anterior al actual y el grupo admite letras y números.
 *
 * @changelog
 * - [Valery D. Ortuno P] Validación de gestión, año y grupo.
 */

namespace App\Http\Requests;

use App\Services\Curso\ListarGestionesService;
use App\Support\DTO\GestionCursoDTO;
use App\Support\Validadores;
use Illuminate\Foundation\Http\FormRequest;

class StoreCursoRequest extends FormRequest
{
    /**
     * El rol docente ya lo exige el middleware `docente` de la ruta; el curso
     * se crea a nombre del usuario autenticado.
     *
     * @return bool  Si hay un usuario autenticado.
     *
     * @author Valery D. Ortuno P <valerydariana98@gmail.com>
     * @since  2026-10-24
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Quita espacios sobrantes y pasa el grupo a mayúsculas antes de validar,
     * para que "  Calculo   I " y "21a" se guarden limpios.
     *
     * @author Valery D. Ortuno P <valerydariana98@gmail.com>
     * @since  2026-10-24
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'grupo' => Validadores::normalizarGrupo($this->input('grupo')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(ListarGestionesService $gestiones): array
    {
        return [
            'id_materia' => Validadores::reglaMateriaId(),
            'grupo' => Validadores::reglaGrupo(),
            'gestion' => Validadores::reglaGestion(array_keys($gestiones->ejecutar())),
            'anio' => Validadores::reglaAnio($this->anioMinimo()),
        ];
    }

    /**
     * Primer año aceptado: el actual, en hora de Bolivia (`app.timezone`).
     *
     * @return int  Año en curso.
     *
     * @author Valery D. Ortuno P <valerydariana98@gmail.com>
     * @since  2026-11-04
     */
    public function anioMinimo(): int
    {
        return now()->year;
    }

    /**
     * Gestión elegida (periodo y año), lista para el servicio de alta.
     *
     * @return GestionCursoDTO  Periodo y año validados.
     *
     * @author Valery D. Ortuno P <valerydariana98@gmail.com>
     * @since  2026-10-24
     */
    public function gestion(): GestionCursoDTO
    {
        return new GestionCursoDTO(
            idTipoGestion: (int) $this->validated('gestion'),
            anio: (int) $this->validated('anio'),
        );
    }


    /**
     * La aplicación está en locale `en`; los mensajes se traducen acá y van
     * sin acentos, como el resto de los textos visibles.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return Validadores::mensajesCurso($this->anioMinimo());
    }

    /** Materia elegida del catálogo. */
    public function idMateria(): int
    {
        return (int) $this->validated('id_materia');
    }

    /** Grupo (letras y numeros, ej: 1, 1A, JJ). */
    public function numeroGrupo(): string
    {
        return (string) $this->validated('grupo');
    }
}

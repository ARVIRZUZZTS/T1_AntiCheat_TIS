<?php

/**
 * @file    ActualizarExamenService.php
 *
 * @author  Diego Tejerina <josediegotejerinamolina@gmail.com>
 *
 * Actualiza datos y relaciones del examen en una transacción (HU 22).
 * Cambiar ambientes no redistribuye estudiantes ni modifica sus inscripciones.
 *
 * @changelog
 * - [Diego Tejerina] Actualización de examen y relaciones.
 * - [Equipo T1] Avisos de cambios a auxiliares y docentes.
 */

namespace App\Services\Examen;

use App\Models\Examen;
use App\Models\Usuario;
use App\Services\Curso\AsegurarCursoEditableService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ActualizarExamenService
{
    use NormalizaDatosExamen;

    public function __construct(
        private readonly ValidarDisponibilidadExamenService $disponibilidad,
        private readonly AsegurarCursoEditableService $editable,
        private readonly NotificarCambiosExamenService $cambios,
    ) {}

    /**
     * Guarda los cambios del examen y de sus relaciones.
     *
     * @param  Examen  $examen  Examen que se edita (ya resuelto por la ruta).
     * @param  array<string, mixed>  $datos  Datos ya validados (validated() del request).
     * @param  Usuario  $editor  Docente autenticado que hace el cambio.
     * @return Examen El examen actualizado, con las relaciones ya escritas.
     *
     * @throws \InvalidArgumentException Si el tipo no existe en el catalogo o la
     *                                   fecha/hora no se puede normalizar.
     */
    public function ejecutar(Examen $examen, array $datos, Usuario $editor): Examen
    {
        $this->editable->asegurarExamenEditable($examen, 'examen');

        return DB::transaction(function () use ($examen, $datos, $editor): Examen {
            $this->disponibilidad->bloquearProgramacion();
            $this->validarDisponibilidad($examen, $datos);

            $antes = $this->cambios->capturar($examen);

            $examen->fecha = $this->fechaIso($datos['fecha']);
            $examen->hora_inicio = $this->horaIso($datos['hora_inicio']);
            $examen->duracion = (int) $datos['duracion'];
            $examen->tipo_examen = $this->idTipoExamen((string) $datos['tipo_examen']);
            $examen->nombre_examen = $this->nombreExamen((string) $datos['tipo_examen'], $datos['nombre_examen'] ?? null);
            // El curso (examen_curso) y el creador no se tocan: se conservan.
            $examen->save();

            // sync() y no attach(): el examen ya tenia relaciones, hay que sumar
            // las nuevas y quitar las que se desmarcaron sin duplicar las que
            // siguen. array_unique porque sync no deduplica los ids de entrada.
            $examen->ambientes()->sync(array_unique($datos['ambientes']));
            $examen->normas()->sync(array_unique($datos['normas'] ?? []));
            $examen->materialesPermitidos()->sync(array_unique($datos['materiales'] ?? []));

            $this->reemplazarMaterialesPersonalizados($examen, $datos['materiales_personalizados'] ?? null);
            $this->reemplazarNormasPersonalizadas($examen, $datos['normas_personalizadas'] ?? null);

            $this->cambios->notificar($examen, $antes, $editor);

            return $examen;
        });
    }

    /** @param array<string, mixed> $datos */
    private function validarDisponibilidad(Examen $examen, array $datos): void
    {
        $inicio = Carbon::createFromFormat('d/m/Y H:i', $datos['fecha'].' '.$datos['hora_inicio']);

        $this->disponibilidad->asegurarDisponible(
            $inicio,
            (int) $datos['duracion'],
            array_map(fn ($id): int => (int) $id, (array) $datos['ambientes']),
            $examen->cursos()
                ->pluck('curso.id_curso')
                ->map(fn ($id): int => (int) $id)
                ->all(),
            (int) $examen->creador,
            (int) $examen->id_examen,
        );
    }

    /**
     * Material escrito a mano: se borra lo anterior y se reescribe con lo que
     * llega, una fila por renglon. El formulario reenvia el textarea entero, asi
     * que reemplazar es mas simple y seguro que diferenciar renglon por renglon,
     * y no deja numeros de linea con huecos.
     */
    private function reemplazarMaterialesPersonalizados(Examen $examen, ?string $texto): void
    {
        $examen->materialesPersonalizados()->delete();

        foreach ($this->lineas($texto) as $linea) {
            $examen->materialesPersonalizados()->create([
                'numero_material' => $linea['numero'],
                'descripcion_material' => $linea['descripcion'],
            ]);
        }
    }

    /**
     * Normas escritas a mano: mismo criterio que el material personalizado.
     */
    private function reemplazarNormasPersonalizadas(Examen $examen, ?string $texto): void
    {
        $examen->normasPersonalizadas()->delete();

        foreach ($this->lineas($texto) as $linea) {
            $examen->normasPersonalizadas()->create([
                'numero_norma' => $linea['numero'],
                'descripcion_norma' => $linea['descripcion'],
            ]);
        }
    }
}

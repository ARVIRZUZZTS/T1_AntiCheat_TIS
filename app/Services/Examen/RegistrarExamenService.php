<?php

/**
 * @file    RegistrarExamenService.php
 *
 * @author  Alex Candia <alex.leonar.candia@gmail.com>
 * @author  Alisson D. Alvarado <alvaradoalissondalet@gmail.com>
 *
 * @created 2026-10-05
 *
 * @updated 2026-10-10
 * @updated 2026-10-24
 * @updated 2026-10-25
 * @updated 2026-10-26
 * @updated 2026-11-04
 *
 * @description
 * Servicio de la feature Examen que da de alta un examen con todo lo que se
 * elige en el modal: tipo, fecha, hora de inicio, duración, ambientes, material y
 * normas del catálogo, y el material y las normas escritas a mano.
 *
 * Tres cosas del esquema obligan a resolverlas acá:
 *
 *  1. `examen.id_examen` es un entero sin secuencia ni default, así que el id
 *     se calcula como max(id)+1 dentro de la transacción, con la tabla bloqueada
 *     para que dos altas simultáneas no se queden con el mismo.
 * 2. La hora de fin no se guarda: es un dato derivado (hora de inicio más
 *     duración) que calcula el propio modelo (`Examen::getHoraFinAttribute()`),
 *     para que no pueda quedar desincronizada con la duración.
 * 3. `material_personalizado` y `norma_personalizada` guardan una fila por
 *     renglón escrito, numerada desde 1.
 *
 * @see  App\Http\Requests\StoreExamenRequest
 * @see  App\Http\Controllers\ExamenController
 * @see  resources/views/components/ui/form-crear-examen.blade.php
 * @see  App\Services\Examen\DividirExamenService
 *
 * @changelog
 * - 2026-10-05  [Alex Candia]  feat: creación inicial del servicio.
 * - 2026-10-10  [Alex Candia]  refactor: deja de calcular y escribir `hora_fin`;
 *   la columna se eliminó y la hora de fin pasa a ser un accesor del modelo.
 * - 2026-10-24  [Alisson D. Alvarado]  feat: delega la lógica de división de estudiantes por ambientes a DividirExamenService.
 * - 2026-10-24  [Diego Tejerina]  feat: crearParaCurso() registra el examen
 *   inicial de HU-16 dentro de la transaccion que administra el alta del curso.
 * - 2026-10-25  [Valery D. Ortuno P]  fix: inscribirEstudiantes() daba el mismo
 *   id a todos los estudiantes (`$siguienteId++` dentro de una arrow function
 *   no avanza), así que crear un examen fallaba en cualquier curso con dos o
 *   más estudiantes; ahora el id sale del índice y la tabla se bloquea.
 * - 2026-10-25  [Valery D. Ortuno P]  revert: se quita crearParaCurso(); Crear
 *   curso vuelve a pedir solo materia, grupo, gestión y año (sin exámenes).
 * - 2026-10-26  [Valery D. Ortuno P]  perf: ambientes, normas y materiales se
 *   agregan con attach() (el examen es nuevo, sync() consultaba antes lo que
 *   ya tenía) y el id del tipo de examen se cachea; son cuatro viajes menos a
 *   la base por alta.
 * - 2026-11-04  [Valery D. Ortuno P]  fix: la hora de inicio va de 06:00 a
 *   22:00 (antes 06:45 a 20:15).
 * - 2026-11-07  [Diego Tejerina]  refactor: la conversion de fecha, hora, tipo
 *   y lineas personalizadas pasa al trait NormalizaDatosExamen, para que la
 *   edicion de examen (Task #261) la reutilice sin copiarla. Sin cambios de
 *   comportamiento en el alta.
 */

namespace App\Services\Examen;

use App\Enums\EstadoEstudianteExamen;
use App\Models\ConfiguracionExamenDocente;
use App\Models\Curso;
use App\Models\EstudianteExamen;
use App\Models\Examen;
use App\Services\Curso\AsegurarCursoEditableService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class RegistrarExamenService
{
    use NormalizaDatosExamen;

    /**
     * Techo de minutos de la duración. No es una regla del dominio sino un
     * tope contra un número sin sentido: nadie examina 300 minutos (5 horas).
     */
    public const DURACION_MAXIMA = 300;

    /**
     * Ventana horaria para empezar un examen, en formato 24 horas. Es la misma que
     * usa el formulario para acotar lo que se escribe, así el campo y la
     * validación no pueden quedar con rangos distintos.
     */
    public const HORA_INICIO_MINIMA = '06:00';

    /**
     * Última hora de inicio admitida (22:00): con la hora en 22, los minutos
     * quedan en 00.
     */
    public const HORA_INICIO_MAXIMA = '22:00';

    public function __construct(
        private readonly DividirExamenService $dividirExamenService,
        private readonly ConfiguracionExamenDocenteService $configuraciones,
        private readonly ValidarDisponibilidadExamenService $disponibilidad,
        private readonly AsegurarCursoEditableService $editable,
    ) {}

    /**
     * Crea el examen y todo lo que se le eligió.
     *
     * @param  Curso  $curso  Curso de la URL, que sigue marcando la vuelta del alta.
     * @param  array<string, mixed>  $datos  Datos ya validados; `cursos` puede traer varios ids.
     * @return Examen Examen creado, con las relaciones ya escritas.
     *
     * @throws InvalidArgumentException Si el tipo no existe en el catálogo.
     * @throws RuntimeException Si no se puede determinar el usuario creador.
     */
    public function ejecutar(Curso $curso, array $datos): Examen
    {
        $cursos = $this->cursosDesdeDatos($curso, $datos);

        foreach ($cursos as $cursoVinculado) {
            $this->editable->asegurarCursoEditable($cursoVinculado, 'tipo_examen');
        }

        $creador = $this->idCreador($curso);

        return DB::transaction(function () use ($cursos, $datos, $creador): Examen {
            // El bloqueo que protege max(id)+1 tambien hace atomica esta segunda
            // comprobacion contra otra alta o edicion concurrente.
            $siguienteId = $this->siguienteIdExamen();
            $this->validarDisponibilidad($cursos, $datos, $creador);

            $examen = new Examen;
            $examen->id_examen = $siguienteId;
            $examen->fecha = $this->fechaIso($datos['fecha']);
            $examen->hora_inicio = $this->horaIso($datos['hora_inicio']);
            $examen->duracion = (int) $datos['duracion'];
            $examen->creador = $creador;
            $examen->tipo_examen = $this->idTipoExamen((string) $datos['tipo_examen']);
            $examen->nombre_examen = $this->nombreExamen((string) $datos['tipo_examen'], $datos['nombre_examen'] ?? null);
            $examen->save();

            $examen->cursos()->attach($this->idsDeCursos($cursos));
            // attach() y no sync(): el examen es nuevo, así que no hay nada que
            // comparar y sync() solo sumaba una consulta por relación. Los ids
            // se deduplican porque attach() no lo hace.
            $examen->ambientes()->attach(array_unique($datos['ambientes']));
            $examen->normas()->attach(array_unique($datos['normas'] ?? []));
            $examen->materialesPermitidos()->attach(array_unique($datos['materiales'] ?? []));

            $this->guardarMaterialesPersonalizados($examen, $datos['materiales_personalizados'] ?? null);
            $this->guardarNormasPersonalizadas($examen, $datos['normas_personalizadas'] ?? null);

            $configuracion = $this->configuraciones->crearPara($examen, $creador);
            $this->inscribirEstudiantes($examen, $cursos, $configuracion);
            $this->asignarEstudiantesAAmbientes($examen, $datos);

            return $examen;
        });
    }

    /**
     * Próximo id de examen.
     *
     * `max()` por sí solo no bloquea: dos altas simultáneas leerían el mismo
     * máximo y el segundo insert pisaría al primero. El bloqueo de tabla en modo
     * SHARE ROW EXCLUSIVE serializa a los escritores y deja pasar a los lectores.
     */
    private function siguienteIdExamen(): int
    {
        $this->disponibilidad->bloquearProgramacion();

        return (int) Examen::query()->max('id_examen') + 1;
    }

    /**
     * Cursos que se vinculan al examen. La lista del formulario manda todos;
     * las paginas de compatibilidad que no la envian conservan el curso de la
     * URL como unico destino.
     *
     * @param  array<string, mixed>  $datos
     * @return Collection<int, Curso>
     */
    private function cursosDesdeDatos(Curso $curso, array $datos): Collection
    {
        $ids = array_values(array_unique(array_map(
            fn (mixed $id): int => (int) $id,
            (array) ($datos['cursos'] ?? [])
        )));

        if ($ids === []) {
            return new Collection([$curso]);
        }

        $porId = Curso::query()->whereIn('id_curso', $ids)->get()->keyBy('id_curso');
        $cursos = collect($ids)->map(fn (int $id): ?Curso => $porId->get($id))->filter()->values();

        return $cursos->isEmpty() ? new Collection([$curso]) : new Collection($cursos->all());
    }

    /**
     * @param  Collection<int, Curso>  $cursos
     * @return list<int>
     */
    private function idsDeCursos(Collection $cursos): array
    {
        return $cursos->pluck('id_curso')
            ->map(fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
    }

    /** @param array<string, mixed> $datos */
    private function validarDisponibilidad(Collection $cursos, array $datos, int $creador): void
    {
        $inicio = Carbon::createFromFormat('d/m/Y H:i', $datos['fecha'].' '.$datos['hora_inicio']);

        $this->disponibilidad->asegurarDisponible(
            $inicio,
            (int) $datos['duracion'],
            array_map(fn ($id): int => (int) $id, (array) $datos['ambientes']),
            $this->idsDeCursos($cursos),
            $creador,
        );
    }

    /**
     * Inscribe a todos los estudiantes de los cursos elegidos en el examen recién creado.
     *
     * Sin esto el monitor en vivo no muestra a nadie: `GenerarReporteAsistenciaService`
     * lista `estudiante_examen` filtrado por examen, y esa tabla queda vacía si
     * el alta no la puebla. El monitor no "hereda" estudiantes del curso.
     *
     * Nota: si el curso no tiene estudiantes, `$filas` queda vacío y no se
     * inserta nada en `estudiante_examen`; por eso el monitor queda vacío.
     *
     * `id_estudiante_examen` es entero sin secuencia (como `id_examen`), así que
     * el id se calcula como max()+1 dentro de la misma transacción que crea el
     * examen, con la tabla bloqueada igual que en siguienteIdExamen().
     *
     * El id de cada fila sale del índice y no de `$siguienteId++`: una arrow
     * function captura las variables por valor, así que el `++` no avanzaba y
     * todos los estudiantes recibían el mismo id (el insert fallaba por clave
     * duplicada en cualquier curso con dos o más estudiantes).
     */
    private function inscribirEstudiantes(
        Examen $examen,
        Collection $cursos,
        ConfiguracionExamenDocente $configuracion,
    ): void {
        DB::statement('LOCK TABLE estudiante_examen IN SHARE ROW EXCLUSIVE MODE');

        $primerId = (int) EstudianteExamen::query()->max('id_estudiante_examen') + 1;
        $filas = [];

        foreach ($cursos as $curso) {
            $estudiantes = $curso->estudiantes()
                ->orderBy('sis_estudiante')
                ->get()
                ->values();

            foreach ($estudiantes as $estudiante) {
                $filas[] = [
                    'id_estudiante_examen' => $primerId + count($filas),
                    'sis_estudiante' => $estudiante->sis_estudiante,
                    'id_examen' => $examen->id_examen,
                    'id_curso' => $curso->id_curso,
                    'id_configuracion_examen' => $configuracion->id_configuracion_examen,
                    'estado' => EstadoEstudianteExamen::Habilitado->value,
                ];
            }
        }

        if ($filas !== []) {
            EstudianteExamen::query()->insert($filas);
        }
    }

    /**
     * Asigna a los estudiantes del examen a los ambientes elegidos delegando
     * la división al servicio correspondiente.
     */
    private function asignarEstudiantesAAmbientes(Examen $examen, array $datos): void
    {
        $ambientes = $datos['ambientes'] ?? [];
        if (! is_array($ambientes) || $ambientes === []) {
            return;
        }

        $divisionPor = $datos['division_por'] ?? null;
        if (! in_array($divisionPor, ['apellido', 'carrera'], true)) {
            return;
        }

        $this->dividirExamenService->dividir($examen, $ambientes, $divisionPor);
    }

    /**
     * Usuario que figura como creador del examen.
     *
     * Todavía no hay login (#29), así que `auth()->id()` viene nulo y se cae al
     * docente del curso: es quien lleva la materia y el que la va a monitorear.
     * Cuando exista la sesión, manda el usuario autenticado.
     */
    private function idCreador(Curso $curso): int
    {
        $id = auth()->id() ?? $curso->docente?->id_usuario;

        if ($id === null) {
            throw new RuntimeException(
                'No se pudo determinar el usuario creador: no hay sesión y el curso no tiene docente.'
            );
        }

        return (int) $id;
    }

    /**
     * Material escrito a mano: una fila por renglón no vacío.
     */
    private function guardarMaterialesPersonalizados(Examen $examen, ?string $texto): void
    {
        foreach ($this->lineas($texto) as $linea) {
            $examen->materialesPersonalizados()->create([
                'numero_material' => $linea['numero'],
                'descripcion_material' => $linea['descripcion'],
            ]);
        }
    }

    /**
     * Normas escritas a mano: una fila por renglón no vacío.
     */
    private function guardarNormasPersonalizadas(Examen $examen, ?string $texto): void
    {
        foreach ($this->lineas($texto) as $linea) {
            $examen->normasPersonalizadas()->create([
                'numero_norma' => $linea['numero'],
                'descripcion_norma' => $linea['descripcion'],
            ]);
        }
    }
}

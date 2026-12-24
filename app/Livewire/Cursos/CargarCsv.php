<?php

namespace App\Livewire\Cursos;

use App\Enums\CursoEstado;
use App\Enums\TipoExamen;
use App\Models\Curso;
use App\Models\Examen;
use App\Services\Curso\AsegurarCursoEditableService;
use App\Services\Curso\CargarListaEstudiantesService;
use App\Services\Curso\ListarCursosDocenteService;
use App\Support\DTO\CargarListaEstudiantesResultado;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * @file    CargarCsv.php
 *
 * @author  Equipo T1
 *
 * @updated 2026-11-24
 *
 * Carga estudiantes por Excel/CSV en cursos activos gestionables (HU 25).
 * La previsualización distingue nuevos y repetidos antes de añadirlos.
 *
 * @changelog
 * - [Equipo T1] Carga de listas y selector de curso.
 * - [OchoaCesar] Previsualización y adición sin reemplazo.
 */
#[Title('Cargar lista de estudiantes — Anticheat TIS')]
class CargarCsv extends Component
{
    use WithFileUploads;

    /**
     * Cursos activos del docente, para el selector (id => nombre).
     *
     * @var array<int, string>
     */
    public array $cursos = [];

    /**
     * Curso elegido: `''` (no `null`) para que el `wire:model` empuje un
     * valor que coincide con la opción placeholder del selector y no deje
     * todos los `<option>` sin marcar (Alpine `updateSelect` con `null`
     * genera `["null"]` y el navegador muestra el primer curso real).
     */
    public string $cursoId = '';

    public bool $esListaMesa = false;

    /**
     * Id del examen de mesa elegido, vacío mientras no se seleccione uno
     * (mismo motivo que `cursoId`: el placeholder del selector).
     */
    public string $examenMesaId = '';

    /** @var array<int, string> */
    public array $examenesMesa = [];

    public ?UploadedFile $archivo = null;

    public string $mensajeError = '';

    public string $mensajeExito = '';

    public bool $mostrarModalAgregados = false;

    public int $nuevosConteo = 0;

    public int $repetidosConteo = 0;

    /**
     * Inicializa el componente. El curso puede llegar preseleccionado por la
     * ruta (?curso=ID); si no, el selector arranca vacío.
     *
     * @param  ?Curso  $curso  Curso preseleccionado (opcional).
     *
     * @throws AuthorizationException Si no puede gestionar el curso recibido.
     * @throws ValidationException Si el curso recibido está archivado.
     */
    public function mount(?Curso $curso = null): void
    {
        $this->cursos = $this->cursosGestionables();

        if ($curso !== null && $curso->exists) {
            Gate::authorize('gestionar', $curso);
            $this->asegurarCursoActivo($curso, 'curso');
            $this->cursoId = (string) $curso->id_curso;
        } elseif (count($this->cursos) === 1) {
            // Con un solo curso disponible el navegador puede marcarlo como
            // seleccionado sin disparar `change`, dejando cursoId vacío y sin
            // mostrar la zona de carga. Se auto-selecciona para evitarlo.
            $this->cursoId = (string) array_key_first($this->cursos);
            $this->updatedCursoId();
        }

        $this->actualizarContextoCurso();
    }

    /**
     * Al cambiar el curso en el selector se descarta el archivo y los avisos:
     * cada curso parte de una carga limpia. Se revalida la selección por si el
     * id llegó manipulado desde el cliente.
     *
     * @throws AuthorizationException Si el curso no es gestionable.
     * @throws ValidationException Si el curso está archivado.
     */
    public function updatedCursoId(): void
    {
        $this->archivo = null;
        $this->mensajeError = '';
        $this->mensajeExito = '';
        $this->mostrarModalAgregados = false;
        $this->nuevosConteo = 0;
        $this->repetidosConteo = 0;
        $this->esListaMesa = false;
        $this->examenMesaId = '';

        if ($this->cursoId === '') {
            $this->examenesMesa = [];

            return;
        }

        $this->asegurarCursoValido($this->cursoSeleccionado());
        $this->actualizarContextoCurso();
    }

    /**
     * Al marcar o desmarcar “lista de mesa” se descarta el archivo elegido para
     * no subir una lista al destino equivocado.
     */
    public function updatedEsListaMesa(): void
    {
        $this->archivo = null;
        $this->mensajeError = '';
        $this->mensajeExito = '';
        $this->mostrarModalAgregados = false;
        $this->nuevosConteo = 0;
        $this->repetidosConteo = 0;

        if (! $this->esListaMesa) {
            $this->examenMesaId = '';
        }
    }

    /**
     * Al cambiar el examen de mesa se descarta el archivo elegido.
     */
    public function updatedExamenMesaId(): void
    {
        $this->archivo = null;
        $this->mensajeError = '';
        $this->mensajeExito = '';
        $this->mostrarModalAgregados = false;
        $this->nuevosConteo = 0;
        $this->repetidosConteo = 0;
    }

    /**
     * Reglas de validación del archivo subido.
     *
     * @return array<string, string>
     */
    public function rules(): array
    {
        return [
            'archivo' => 'required|file|mimes:xlsx,xls,csv|max:5120',
            'examenMesaId' => $this->esListaMesa
                ? 'required|integer|in:'.implode(',', array_keys($this->examenesMesa))
                : 'nullable',
        ];
    }

    /**
     * Mensajes de validación del archivo.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'archivo.required' => 'Debe seleccionar un archivo Excel o CSV.',
            'archivo.mimes' => 'Formato de archivo no válido. Suba un archivo Excel o CSV.',
            'archivo.max' => 'El archivo no puede superar los 5 MB.',
            'examenMesaId.required' => 'Seleccione el examen de mesa al que pertenece la lista.',
            'examenMesaId.integer' => 'Seleccione un examen de mesa válido.',
            'examenMesaId.in' => 'El examen de mesa seleccionado no pertenece a este curso.',
        ];
    }

    /**
     * Procesa la carga. Si el curso ya tiene estudiantes, previsualiza el
     * archivo (nuevos vs. repetidos) y abre el modal de confirmación de
     * adición en vez de guardar; si no, carga directamente.
     *
     * @param  CargarListaEstudiantesService  $servicio  Servicio de carga.
     */
    public function cargar(CargarListaEstudiantesService $servicio): void
    {
        $this->validate();
        $curso = $this->cursoSeleccionado();
        $this->asegurarCursoValido($curso);

        if ($this->esListaMesa) {
            $examen = $this->examenMesaSeleccionado();

            if ($examen === null) {
                $this->addError('examenMesaId', 'Seleccione un examen de mesa válido.');

                return;
            }

            if ($this->examenTieneEstudiantes($examen)) {
                try {
                    $previa = $servicio->previsualizarMesa($curso, $examen, $this->archivo);
                } catch (ValidationException $error) {
                    $this->mensajeError = $error->validator->errors()->first() ?: 'No se pudo leer el archivo.';

                    return;
                } catch (InvalidArgumentException $error) {
                    $this->mensajeError = $error->getMessage();

                    return;
                } catch (\Throwable) {
                    $this->mensajeError = 'No se pudo leer el archivo. Inténtalo de nuevo.';

                    return;
                }

                $this->mensajeError = '';
                $this->nuevosConteo = $previa->nuevos;
                $this->repetidosConteo = $previa->repetidos;
                $this->mostrarModalAgregados = true;

                return;
            }

            $this->procesarMesa($servicio, $curso, $examen);

            return;
        }

        if ($this->cursoTieneEstudiantes($curso)) {
            try {
                $previa = $servicio->previsualizar($curso, $this->archivo);
            } catch (ValidationException $error) {
                $this->mensajeError = $error->validator->errors()->first() ?: 'No se pudo leer el archivo.';

                return;
            } catch (InvalidArgumentException $error) {
                $this->mensajeError = $error->getMessage();

                return;
            } catch (\Throwable) {
                $this->mensajeError = 'No se pudo leer el archivo. Inténtalo de nuevo.';

                return;
            }

            $this->mensajeError = '';
            $this->nuevosConteo = $previa->nuevos;
            $this->repetidosConteo = $previa->repetidos;
            $this->mostrarModalAgregados = true;

            return;
        }

        $this->procesar($servicio, $curso);
    }

    /**
     * Confirma la adición de los estudiantes nuevos desde el modal. Si el
     * archivo no trae ninguno nuevo, solo cierra el modal: no se sube nada.
     *
     * @param  CargarListaEstudiantesService  $servicio  Servicio de carga.
     */
    public function confirmarAgregacion(CargarListaEstudiantesService $servicio): void
    {
        if ($this->nuevosConteo === 0) {
            $this->cancelarAgregacion();

            return;
        }

        $this->validate();
        $curso = $this->cursoSeleccionado();
        $this->asegurarCursoValido($curso);

        if ($this->esListaMesa) {
            $examen = $this->examenMesaSeleccionado();

            if ($examen === null) {
                $this->addError('examenMesaId', 'Seleccione un examen de mesa válido.');

                return;
            }

            $this->procesarMesa($servicio, $curso, $examen);

            return;
        }

        $this->procesar($servicio, $curso);
    }

    /**
     * Cierra el modal de adición sin tocar la base de datos.
     */
    public function cancelarAgregacion(): void
    {
        $this->mostrarModalAgregados = false;
        $this->nuevosConteo = 0;
        $this->repetidosConteo = 0;
    }

    /**
     * Descarta el archivo y los avisos sin salir de la pantalla de carga.
     */
    public function cancelar(): void
    {
        $this->archivo = null;
        $this->mensajeError = '';
        $this->mensajeExito = '';
        $this->mostrarModalAgregados = false;
        $this->nuevosConteo = 0;
        $this->repetidosConteo = 0;
    }

    public function render(): mixed
    {
        return view('livewire.cursos.cargar-csv');
    }

    /**
     * Ejecuta la carga, arma el banner de resumen y cierra el modal si estaba
     * abierto. La carga solo añade estudiantes; los repetidos se ignoran.
     *
     * @param  CargarListaEstudiantesService  $servicio  Servicio de carga.
     * @param  Curso  $curso  Curso destino.
     */
    private function procesar(CargarListaEstudiantesService $servicio, Curso $curso): void
    {
        try {
            $resultado = $servicio->ejecutar($curso, $this->archivo, (int) auth()->id());

            $this->archivo = null;
            $this->mensajeError = '';
            $this->mostrarModalAgregados = false;
            $this->nuevosConteo = 0;
            $this->repetidosConteo = 0;
            $this->mensajeExito = $this->resumen($resultado);
        } catch (ValidationException $error) {
            $this->mostrarModalAgregados = false;
            $this->mensajeError = $error->validator->errors()->first() ?: 'No se pudo completar la carga.';
        } catch (InvalidArgumentException $error) {
            $this->mostrarModalAgregados = false;
            $this->mensajeError = $error->getMessage();
        } catch (\Throwable) {
            $this->mostrarModalAgregados = false;
            $this->mensajeError = 'No se pudo completar la carga. Inténtalo de nuevo.';
        }
    }

    /**
     * Ejecuta la carga de una lista de mesa solo para el examen elegido.
     */
    private function procesarMesa(
        CargarListaEstudiantesService $servicio,
        Curso $curso,
        Examen $examen,
    ): void {
        try {
            $resultado = $servicio->ejecutarMesa($curso, $examen, $this->archivo, (int) auth()->id());

            $this->archivo = null;
            $this->mensajeError = '';
            $this->mostrarModalAgregados = false;
            $this->nuevosConteo = 0;
            $this->repetidosConteo = 0;
            $this->mensajeExito = $this->resumenMesa($resultado, $examen);
        } catch (ValidationException $error) {
            $this->mostrarModalAgregados = false;
            $this->mensajeError = $error->validator->errors()->first() ?: 'No se pudo completar la carga.';
        } catch (InvalidArgumentException $error) {
            $this->mostrarModalAgregados = false;
            $this->mensajeError = $error->getMessage();
        } catch (\Throwable) {
            $this->mostrarModalAgregados = false;
            $this->mensajeError = 'No se pudo completar la carga. Inténtalo de nuevo.';
        }
    }

    /**
     * Resumen legible de la carga para el banner de éxito.
     *
     * @param  CargarListaEstudiantesResultado  $resultado  Resultado de la carga.
     * @return string Mensaje con añadidos, habilitados, deshabilitados, repetidos, duplicados y omitidos.
     */
    private function resumen(CargarListaEstudiantesResultado $resultado): string
    {
        return sprintf(
            'Se añadieron %d estudiante(s) nuevo(s): %d habilitado(s), %d deshabilitado(s) por la central de riesgos. '
            .'Repetidos ignorados: %d. Duplicados en el archivo: %d. Filas omitidas: %d.',
            $resultado->inscripcionesNuevas,
            $resultado->habilitados,
            $resultado->deshabilitados,
            $resultado->yaInscritos,
            count($resultado->sisDuplicadosEnArchivo),
            count($resultado->sisInvalidos),
        );
    }

    private function resumenMesa(CargarListaEstudiantesResultado $resultado, Examen $examen): string
    {
        return sprintf(
            'Se añadieron %d estudiante(s) a la lista de mesa de %s: %d habilitado(s), '
            .'%d deshabilitado(s) por la central de riesgos. Repetidos en el examen: %d. '
            .'Duplicados en el archivo: %d. Filas omitidas: %d.',
            $resultado->estudianteExamenesCreados,
            $this->etiquetaExamenMesa($examen),
            $resultado->habilitados,
            $resultado->deshabilitados,
            $resultado->yaInscritos,
            count($resultado->sisDuplicadosEnArchivo),
            count($resultado->sisInvalidos),
        );
    }

    /**
     * Cursos del docente autenticado que puede gestionar y no están archivados.
     *
     * @return array<int, string>
     */
    private function cursosGestionables(): array
    {
        return app(ListarCursosDocenteService::class)
            ->activos((int) auth()->id())
            ->pluck('nombre_curso', 'id_curso')
            ->all();
    }

    /**
     * Curso elegido en el selector, buscado dentro de los gestionables.
     */
    private function cursoSeleccionado(): ?Curso
    {
        if ($this->cursoId === '' || ! array_key_exists($this->cursoId, $this->cursos)) {
            return null;
        }

        return Curso::find($this->cursoId);
    }

    /**
     * Indica si el curso ya tiene al menos un estudiante inscrito.
     *
     * @param  Curso  $curso  Curso a comprobar.
     */
    private function cursoTieneEstudiantes(Curso $curso): bool
    {
        return DB::table('estudiante_curso')->where('id_curso', $curso->id_curso)->exists();
    }

    private function actualizarContextoCurso(): void
    {
        $curso = $this->cursoSeleccionado();

        if ($curso === null) {
            $this->examenesMesa = [];
            $this->examenMesaId = '';

            return;
        }

        $this->examenesMesa = $this->examenesMesaDelCurso($curso);

        if ($this->examenMesaId !== '' && ! array_key_exists($this->examenMesaId, $this->examenesMesa)) {
            $this->examenMesaId = '';
        }
    }

    /** @return array<int, string> */
    private function examenesMesaDelCurso(Curso $curso): array
    {
        return $curso->examenes()
            ->whereHas(
                'tipoExamen',
                fn (Builder $query): Builder => $query->where('nombre_tipo_examen', TipoExamen::ExamenDeMesa->value)
            )
            ->orderBy('fecha')
            ->orderBy('hora_inicio')
            ->orderBy('id_examen')
            ->get()
            ->mapWithKeys(fn (Examen $examen): array => [
                (int) $examen->id_examen => $this->etiquetaExamenMesa($examen),
            ])
            ->all();
    }

    private function examenMesaSeleccionado(): ?Examen
    {
        $curso = $this->cursoSeleccionado();

        if ($curso === null || $this->examenMesaId === '') {
            return null;
        }

        return Examen::query()
            ->whereKey($this->examenMesaId)
            ->whereHas(
                'tipoExamen',
                fn (Builder $query): Builder => $query->where('nombre_tipo_examen', TipoExamen::ExamenDeMesa->value)
            )
            ->whereHas(
                'cursos',
                fn (Builder $query): Builder => $query->where('curso.id_curso', $curso->id_curso)
            )
            ->first();
    }

    private function examenTieneEstudiantes(Examen $examen): bool
    {
        return DB::table('estudiante_examen')->where('id_examen', $examen->id_examen)->exists();
    }

    private function etiquetaExamenMesa(Examen $examen): string
    {
        $nombre = trim((string) $examen->nombre_examen);
        $nombre = $nombre !== '' ? $nombre : 'Examen de mesa';
        $fecha = $examen->fecha !== null
            ? Carbon::parse($examen->fecha)->format('d/m/Y')
            : 'Sin fecha';
        $hora = $examen->hora_inicio !== null ? substr((string) $examen->hora_inicio, 0, 5) : null;

        return $nombre.' · '.$fecha.($hora !== null ? ' '.$hora : '');
    }

    /**
     * Garantiza que el curso elegido existe, es gestionable y es editable.
     *
     * @param  ?Curso  $curso  Curso elegido (o null).
     *
     * @throws AuthorizationException Si el curso no es gestionable.
     * @throws ValidationException Si el curso no existe o está archivado.
     */
    private function asegurarCursoValido(?Curso $curso): void
    {
        if ($curso === null) {
            $this->cursoId = '';

            throw ValidationException::withMessages([
                'cursoId' => 'Debe seleccionar un curso válido.',
            ]);
        }

        Gate::authorize('gestionar', $curso);
        $this->asegurarCursoActivo($curso, 'cursoId');
    }

    private function asegurarCursoActivo(Curso $curso, string $campo): void
    {
        if ($curso->estado !== CursoEstado::EnCurso->value) {
            throw ValidationException::withMessages([
                $campo => 'Solo puedes cargar estudiantes en cursos activos.',
            ]);
        }

        app(AsegurarCursoEditableService::class)->asegurarCursoEditable($curso, $campo);
    }
}

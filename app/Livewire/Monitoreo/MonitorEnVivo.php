<?php

/**
 * @file    MonitorEnVivo.php
 *
 * @author  David E. Chavez T. <virzuzz12345@gmail.com>
 *
 * @updated 2026-11-23
 * @updated 2026-12-08
 * @updated 2026-12-23
 *
 * Monitor de ingresos e incidencias, con búsqueda, paginación y exámenes compartidos.
 * Los parámetros de los eventos deben coincidir con los enviados por los modales.
 * El informe se cachea por examen y se invalida al registrar acciones o incidencias.
 *
 * @changelog
 * - [David E. Chavez T.] Creación del monitor Livewire.
 * - [T1] Optimización del informe calculado.
 * - [Diego Tejerina] Filtros, búsqueda y caché del informe.
 * - [Valery D. Ortuno P] Incidencias, acceso de auxiliares y exámenes compartidos.
 * - 2026-12-08  [Valery D. Ortuno P]  feat: tiempo real. Cada 5 s la vista
 *   llama a `verificarCambios()`, que con una sola consulta liviana revisa si
 *   hubo ingresos, incidencias o cambios de estado en el examen; solo si los
 *   hubo vuelve a armar la lista, si no, no se redibuja nada. Sin examen
 *   abierto, cada 30 s `verificarApertura()` revisa si alguno ya entro en su
 *   horario y lo muestra sin recargar la pagina. Con dos examenes seguidos,
 *   el que esta en curso tiene prioridad y, al terminar, el monitor pasa solo
 *   al siguiente.
 * - 2026-12-23  [OchoaCesar]  feat: tiempo efectivo. `iniciarExamen()` guarda
 *   el clic de «Iniciar examen» en `examen.iniciado_en` (idempotente, con
 *   lectura fresca de la columna para no pisar el inicio de otro docente y
 *   solo en la ventana del examen); la huella del poll de 5 s incluye esa
 *   columna, así los demás monitores cambian de botón a cronómetro solos.
 *   `conteoIngresados()` suma los presentes sobre el total de inscritos para
 *   el contador del título.
 */

namespace App\Livewire\Monitoreo;

use App\Enums\CursoEstado;
use App\Enums\TipoInfraccion;
use App\Models\Estudiante;
use App\Models\Examen;
use App\Models\Rol;
use App\Models\Usuario;
use App\Services\Asistencia\RegistroIngresoService;
use App\Services\Auxiliar\AccesoAuxiliarService;
use App\Services\CentralRiesgo\RegistrarIncidenciaService;
use App\Services\Monitoreo\GenerarReporteAsistenciaService;
use App\Support\DTO\RegistroIncidenciaDTO;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * @author   David E. Chavez T. <virzuzz12345@gmail.com>
 *
 * @since    2026-10-10
 */
class MonitorEnVivo extends Component
{
    use WithFileUploads;

    /**
     * Examen que sigue el monitor, fijado en `mount()` y no editable desde el
     * navegador.
     */
    #[Locked]
    public int $idExamen = 0;

    #[Locked]
    public int $idDocenteConfiguracion = 0;

    /**
     * Página actual de la tabla de estudiantes.
     */
    public int $pagina = 1;

    /**
     * Huella del examen en la última verificación (ingresos, incidencias y
     * estados); vacía hasta la primera. Ver `verificarCambios()`.
     */
    #[Locked]
    public string $firmaCambios = '';

    /**
     * Filtro activo de la tabla: 'todos', 'pendientes' o 'tramposos'.
     */
    public string $filtro = 'todos';

    /**
     * Término de búsqueda por nombre o código SIS.
     */
    public string $busqueda = '';

    /**
     * Vista activa del monitor: 'ingreso' (control de ingreso) o 'monitor'
     * (control durante el examen).
     */
    public string $modoVista = 'ingreso';

    /**
     * Reporte activo cuando `modoVista` es 'reportes'.
     */
    #[Locked]
    public string $tabReporte = 'asistencia';

    /**
     * Mensaje de éxito de la última acción, vacío mientras no haya ninguna.
     */
    public string $mensajeExito = '';

    /**
     * Mensaje de error de la última acción, vacío mientras no haya ninguna.
     */
    public string $mensajeError = '';

    /** Evidencia opcional que acompaña la incidencia actual. */
    public ?TemporaryUploadedFile $evidenciaIncidencia = null;

    /**
     * True mientras se muestra el modal de confirmación de una incidencia
     * recién registrada; vuelve a false al presionar "Aceptar".
     */
    public bool $incidenciaRegistrada = false;

    /**
     * Servicio que arma el reporte de asistencia del examen.
     */
    private GenerarReporteAsistenciaService $servicioReporte;

    /**
     * Servicio que persiste las acciones del control de ingreso.
     */
    private RegistroIngresoService $servicioIngreso;

    /**
     * Prefijo de la clave de caché del informe de asistencia, una por examen.
     *
     * Pública para que otras pantallas que escriban en el mismo examen puedan
     * invalidar la misma clave.
     */
    public const CACHE_INFORME_PREFIJO = 'monitoreo.informe.';

    /**
     * Minutos que se cachea el informe antes de volver a consultar la base.
     */
    private const CACHE_INFORME_MINUTOS = 1;

    /**
     * Resuelve los servicios en cada ciclo del componente.
     */
    public function boot(): void
    {
        $this->servicioReporte = app(GenerarReporteAsistenciaService::class);
        $this->servicioIngreso = app(RegistroIngresoService::class);
    }

    /**
     * Fija el examen más reciente, que es el que el monitor sigue.
     */
    public function mount(string $modo = 'ingreso', string $tabReporte = 'asistencia'): void
    {
        $this->modoVista = in_array($modo, ['ingreso', 'monitor', 'reportes'], true) ? $modo : 'ingreso';
        $this->tabReporte = in_array($tabReporte, ['asistencia', 'horarios', 'ingresos'], true)
            ? $tabReporte
            : 'asistencia';

        $ahora = now();

        $consulta = $this->consultaExamenesAccesibles();

        // 1. Se prioriza un examen cuya ventana incluya el momento actual
        //    (registro abierto o en curso), para que el monitor no "pierda" el
        //    examen cuando llega su hora de inicio.
        $examen = $this->examenAbiertoAhora();

        // 2. Si no hay uno en curso, el más próximo a futuro.
        if ($examen === null) {
            $examen = $consulta
                ->where(function ($query) use ($ahora): void {
                    $query->where('fecha', '>', $ahora->toDateString())
                        ->orWhere(function ($subquery) use ($ahora): void {
                            $subquery->where('fecha', $ahora->toDateString())
                                ->where('hora_inicio', '>=', $ahora->format('H:i:s'));
                        });
                })
                ->orderBy('fecha')
                ->orderBy('hora_inicio')
                ->first();
        }

        // 3. Último recurso: el más reciente.
        if ($examen === null) {
            $examen = $this->consultaExamenesAccesibles()
                ->orderByDesc('fecha')
                ->orderByDesc('id_examen')
                ->first();
        }

        if ($examen === null) {
            $this->idExamen = 0;

            return;
        }

        $this->idExamen = (int) $examen->id_examen;
        $this->idDocenteConfiguracion = $this->resolverDocenteConfiguracion($examen);

        if (auth()->check()) {
            $habilidad = $this->modoVista === 'ingreso' ? 'ingresar' : 'monitorear';
            Gate::authorize($habilidad, $examen);
        }
    }

    /**
     * Reporte de asistencia completo del examen, cacheado un minuto.
     *
     * `#[Computed]` solo memoiza dentro del mismo request: cada tecla del
     * buscador (`wire:model.live.debounce`) es un request nuevo, así que sin
     * esta caché el filtro/búsqueda recalculaba el informe completo —y sus
     * ~10 consultas— en cada una. Se invalida en `ejecutarAccion()` para que
     * una escritura propia (confirmar/rechazar/permitir ingreso, registrar
     * tramposo) se vea de inmediato y no quede pisada por una versión vieja.
     *
     * @return array{examen: Examen, estudiantes: Collection<int, array<string, mixed>>}
     */
    #[Computed]
    public function informe(): array
    {
        if ($this->idExamen === 0) {
            return [];
        }

        return Cache::remember(
            $this->claveCacheInforme(),
            now()->addMinutes(self::CACHE_INFORME_MINUTOS),
            fn (): array => $this->servicioReporte->ejecutar(
                $this->idExamen,
                idDocente: $this->idDocenteConfiguracion,
                todosLosEstudiantes: true,
            ),
        );
    }

    /**
     * Examen que sigue el monitor.
     */
    #[Computed]
    public function examen(): ?Examen
    {
        if ($this->idExamen === 0) {
            return null;
        }

        return $this->informe['examen'];
    }

    /**
     * Curso usado para los reportes en vivo del examen que sigue el monitor.
     */
    #[Computed]
    public function idCursoReporte(): ?int
    {
        $curso = $this->examen?->cursos->sortBy('id_curso')->first();

        return $curso === null ? null : (int) $curso->id_curso;
    }

    /**
     * Estudiantes del examen que pasan el filtro y la búsqueda actuales,
     * paginados.
     *
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    #[Computed]
    public function estudiantes(): LengthAwarePaginator
    {
        if ($this->idExamen === 0) {
            return new LengthAwarePaginator(
                collect(),
                0,
                (int) config('monitoreo.por_pagina', 10),
                1,
                ['path' => LengthAwarePaginator::resolveCurrentPath()],
            );
        }

        $todos = $this->estudiantesFiltrados();
        $porPagina = (int) config('monitoreo.por_pagina', 10);
        $pagina = max(1, $this->pagina);

        return new LengthAwarePaginator(
            $todos->forPage($pagina, $porPagina)->values(),
            $todos->count(),
            $porPagina,
            $pagina,
            ['path' => LengthAwarePaginator::resolveCurrentPath()],
        );
    }

    /**
     * Ingresados sobre el total de inscritos, para el contador del título.
     *
     * Sale del informe completo (no de la página visible ni del filtro
     * actual): `presente` es quien ya tiene fila en `registro_asistencia`.
     * El poll de 5 s invalida el informe cuando entra alguien, así que el
     * contador se actualiza solo en menos de 5 s.
     *
     * @return array{ingresados: int, total: int}
     */
    #[Computed]
    public function conteoIngresados(): array
    {
        if ($this->idExamen === 0) {
            return ['ingresados' => 0, 'total' => 0];
        }

        $estudiantes = $this->informe()['estudiantes'];

        return [
            'ingresados' => $estudiantes->where('estado_asistencia', 'presente')->count(),
            'total' => $estudiantes->count(),
        ];
    }

    /**
     * Aplica el filtro de estado y la búsqueda por nombre/SIS sobre el
     * informe completo, antes de paginar.
     *
     * Antes esto lo hacía un script en el navegador, ocultando filas ya
     * pintadas: por eso la página traía los 50 inscritos de una sola vez
     * (`config('monitoreo.por_pagina')` era 50). Al paginar de a pocos en el
     * servidor, el filtro y la búsqueda tienen que viajar con la consulta
     * para seguir alcanzando a todo el curso y no solo a la página visible.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function estudiantesFiltrados(): Collection
    {
        if ($this->idExamen === 0) {
            return collect();
        }

        if ($this->modoVista === 'ingreso' && trim($this->busqueda) === '') {
            return collect();
        }

        $todos = $this->informe['estudiantes'] ?? collect();

        if ($this->modoVista === 'ingreso') {
            $todos = $todos->whereIn('estado_asistencia', ['pendiente', 'presente', 'rechazado'])->values();
        } else {
            $todos = $todos->whereIn('estado_asistencia', ['presente', 'pendiente', 'rechazado'])->values();
        }

        $filtrados = match ($this->filtro) {
            'pendientes' => $todos->where('estado_asistencia', 'pendiente'),
            'habilitados' => $todos->where('habilitado', true),
            'deshabilitados' => $todos->where('habilitado', false),
            'central-riesgos' => $todos->filter(
                fn (array $fila): bool => ($fila['incidencia'] ?? null) !== null
            ),
            'tramposos' => $todos->filter(
                fn (array $fila): bool => ($fila['incidencia']['tipo'] ?? null) === TipoInfraccion::Tramposo->value
            ),
            default => $todos,
        };

        $termino = Str::lower(trim($this->busqueda));

        if ($termino !== '') {
            $filtrados = $filtrados
                ->filter(function (array $fila) use ($termino): bool {
                    $texto = Str::lower(trim($fila['sis'].' '.$fila['nombre'].' '.$fila['apellido']));

                    return str_contains($texto, $termino);
                })
                ->values();
        }

        return $filtrados
            ->sort(function (array $a, array $b): int {
                if ($this->modoVista === 'ingreso') {
                    // Pendientes primero, luego ingresados.
                    $prioridadA = $a['estado_asistencia'] === 'pendiente' ? 0 : 1;
                    $prioridadB = $b['estado_asistencia'] === 'pendiente' ? 0 : 1;
                } else {
                    // Monitor: ingresados primero, el resto (incidencias + pendientes) después.
                    $prioridadA = ($a['estado_asistencia'] === 'presente') ? 0 : 1;
                    $prioridadB = ($b['estado_asistencia'] === 'presente') ? 0 : 1;
                }

                if ($prioridadA !== $prioridadB) {
                    return $prioridadA <=> $prioridadB;
                }

                $nombreA = Str::lower(trim(($a['nombre'] ?? '').' '.($a['apellido'] ?? '')));
                $nombreB = Str::lower(trim(($b['nombre'] ?? '').' '.($b['apellido'] ?? '')));

                return $nombreA <=> $nombreB;
            })
            ->values();
    }

    /**
     * Cambia la página visible de la tabla.
     *
     * @param  int  $pagina  Página solicitada por la paginación.
     */
    /**
     * Cambia la vista activa del monitor (ingreso / monitor) y vuelve a la
     * primera página.
     */
    public function totalProximosExamenes(): int
    {
        return $this->consultaExamenesAccesibles()
            ->where('fecha', '>=', now()->toDateString())
            ->count();
    }

    public function textoProximosExamenes(): string
    {
        $total = $this->totalProximosExamenes();

        if ($total > 5) {
            return 'Próximos 5+ exámenes';
        }

        return 'Próximos '.$total.' '.($total === 1 ? 'examen' : 'exámenes');
    }

    public function seleccionarExamen(int $idExamen): void
    {
        $examen = $this->consultaExamenesAccesibles()
            ->where('id_examen', $idExamen)
            ->first();

        if ($examen === null) {
            return;
        }

        $this->idExamen = (int) $examen->id_examen;
        $this->idDocenteConfiguracion = $this->resolverDocenteConfiguracion($examen);
        Cache::forget($this->claveCacheInforme());
        $this->pagina = 1;
        $this->busqueda = '';
        $this->filtro = 'todos';
    }

    public function proximosExamenes(): array
    {
        $examenes = $this->consultaExamenesAccesibles()
            ->with(['cursos', 'ambientes', 'tipoExamen'])
            ->where('fecha', '>=', now()->toDateString())
            ->orderBy('fecha')
            ->orderBy('hora_inicio')
            ->limit(5)
            ->get();

        return $examenes->map(function (Examen $examen): array {
            $cursoIds = $examen->cursos->pluck('id_curso');

            $auxiliares = 0;
            if ($cursoIds->isNotEmpty()) {
                $auxiliares = DB::table('auxiliar_curso')
                    ->whereIn('id_curso', $cursoIds)
                    ->distinct()
                    ->count('id_auxiliar');
            }

            $ingresos = (int) DB::table('registro_asistencia')
                ->where('id_examen', $examen->id_examen)
                ->distinct('id_estudiante')
                ->count('id_estudiante');

            $inicio = Carbon::parse($examen->fecha.' '.$examen->hora_inicio);
            $minutosParaInicio = (int) now()->diffInMinutes($inicio, false);

            if ($minutosParaInicio <= 0) {
                $tiempoRestante = 'En curso';
            } elseif ($minutosParaInicio < 60) {
                $tiempoRestante = 'En '.$minutosParaInicio.' min';
            } elseif ($minutosParaInicio < 1440) {
                $horas = intdiv($minutosParaInicio, 60);
                $minutos = $minutosParaInicio % 60;
                $tiempoRestante = 'En '.$horas.' h '.$minutos.' min';
            } elseif ($minutosParaInicio < 10080) {
                $dias = intdiv($minutosParaInicio, 1440);
                $horas = intdiv($minutosParaInicio % 1440, 60);
                $tiempoRestante = 'En '.$dias.' días '.$horas.' h';
            } else {
                $tiempoRestante = '+7 días';
            }

            return [
                'id' => $examen->id_examen,
                'materias' => $examen->cursos->pluck('nombre_curso')->implode(', '),
                'tipo' => trim((string) ($examen->nombre_examen ?? '')) ?: ($examen->tipoExamen->nombre_tipo_examen ?? 'Sin tipo'),
                'fecha' => $examen->fecha,
                'hora_inicio' => substr((string) $examen->hora_inicio, 0, 5),
                'hora_fin' => $examen->hora_fin ? substr((string) $examen->hora_fin, 0, 5) : null,
                'ambientes' => $examen->ambientes->pluck('nombre_ambiente')->implode(', '),
                'ingresos' => $ingresos,
                'auxiliares' => $auxiliares,
                'estado' => 'Programado',
                'minutos_para_inicio' => $minutosParaInicio,
                'tiempo_restante' => $tiempoRestante,
            ];
        })->all();
    }

    public function cambiarVista(string $vista): void
    {
        if (! in_array($vista, ['ingreso', 'monitor'], true)) {
            return;
        }

        $this->modoVista = $vista;
        $this->pagina = 1;
    }

    public function irPagina(int $pagina): void
    {
        $this->pagina = max(1, $pagina);
    }

    /**
     * Cambia el filtro de estado de la tabla y vuelve a la primera página.
     *
     * @param  string  $filtro  'todos', 'pendientes' o 'tramposos'.
     */
    public function filtrar(string $filtro): void
    {
        if (! in_array($filtro, ['todos', 'pendientes', 'habilitados', 'deshabilitados', 'central-riesgos', 'tramposos'], true)) {
            return;
        }

        $this->filtro = $filtro;
        $this->pagina = 1;
    }

    /**
     * `wire:model.live.debounce.350ms="busqueda"` llama a este hook solo con
     * cada tecla (con el debounce ya aplicado): vuelve a la primera página
     * para que un resultado nuevo no quede mostrando una página vacía.
     */
    public function updatedBusqueda(): void
    {
        $this->pagina = 1;
    }

    /**
     * Enter dentro del buscador sigue sin botón "Buscar" visible, pero el
     * `<form>` necesita *algún* `wire:submit` para no hacer un submit nativo
     * (recargaría la página): `busqueda` ya viaja sola por `wire:model.live`,
     * así que acá alcanza con repetir el mismo reseteo de página.
     */
    public function buscar(): void
    {
        $this->pagina = 1;
    }

    public function limpiarBusqueda(): void
    {
        $this->busqueda = '';
        $this->pagina = 1;
        $this->filtro = 'todos';
    }

    /**
     * Abre el registro de incidencia de un estudiante que no está en la lista
     * del examen (no inscrito o no registrado en la base). Si lo buscado son
     * dígitos, el SIS llega precargado; si es un nombre, llegan precargados
     * los nombres y apellidos (separarNombreCompleto()).
     *
     * @author Valery D. Ortuno P <valerydariana98@gmail.com>
     *
     * @since  2026-10-25
     */
    public function abrirRegistroNoInscrito(): void
    {
        $termino = trim($this->busqueda);

        if ($termino !== '' && preg_match('/^\d+$/', $termino) === 1 && ! preg_match('/^\d{9}$/', $termino)) {
            $this->mensajeError = 'SIS inválido.';

            return;
        }

        $esSis = preg_match('/^\d{9}$/', $termino) === 1;

        $this->dispatch(
            'abrir-modal-no-inscrito',
            estudiante: $this->datosEstudiante($esSis ? $termino : ''),
            sugerido: $this->separarNombreCompleto($esSis ? '' : $termino),
        );
    }

    /**
     * Reparte un nombre completo buscado entre nombres y apellidos: con 2
     * palabras, 1 y 1; con 3, 1 nombre y 2 apellidos; con 4, 2 y 2; con 5 o
     * más, los 2 primeros son nombres y el resto apellidos.
     *
     * @param  string  $nombreCompleto  Lo escrito en el buscador.
     * @return array{nombre: string, apellido: string}
     *
     * @author Valery D. Ortuno P <valerydariana98@gmail.com>
     *
     * @since  2026-10-25
     */
    private function separarNombreCompleto(string $nombreCompleto): array
    {
        $palabras = preg_split('/\s+/', trim($nombreCompleto), -1, PREG_SPLIT_NO_EMPTY);
        $cantidadNombres = count($palabras) <= 3 ? 1 : 2;

        return [
            'nombre' => implode(' ', array_slice($palabras, 0, $cantidadNombres)),
            'apellido' => implode(' ', array_slice($palabras, $cantidadNombres)),
        ];
    }

    /**
     * El modal del no inscrito pregunta por un SIS mientras se escribe: si
     * existe muestra sus nombres y apellidos; si no, los pide. Responde con
     * un evento para que el componente UI no dependa de Livewire.
     *
     * @param  string  $sis  Código SIS escrito en el modal.
     *
     * @author Valery D. Ortuno P <valerydariana98@gmail.com>
     *
     * @since  2026-10-25
     */
    #[On('consultar-no-inscrito')]
    public function consultarEstudiante(string $sis): void
    {
        $this->dispatch('estudiante-no-inscrito-consultado', estudiante: $this->datosEstudiante($sis));
    }

    /**
     * @return array{sis: string, existe: bool, nombre: string, apellido: string, verificado: bool}
     */
    private function datosEstudiante(string $sis): array
    {
        $sis = trim($sis);
        $estudiante = $sis === '' ? null : Estudiante::query()->find($sis);

        return [
            'sis' => $sis,
            'existe' => $estudiante !== null,
            'nombre' => (string) ($estudiante?->nombre_estudiante ?? ''),
            'apellido' => (string) ($estudiante?->apellido_estudiante ?? ''),
            'verificado' => (bool) ($estudiante?->verificado ?? true),
        ];
    }

    /**
     * Rol con el que registra el usuario, para mostrar el estado en los modales:
     * un auxiliar registra "En revision" y un docente "Confirmado".
     *
     * @author Valery D. Ortuno P <valerydariana98@gmail.com>
     *
     * @since  2026-10-25
     */
    #[Computed]
    public function registraComoAuxiliar(): bool
    {
        return RegistrarIncidenciaService::esAuxiliar($this->registrador());
    }

    /** Cierra el modal de confirmación del registro (botón Aceptar). */
    #[On('cerrar-resumen-incidencia')]
    public function cerrarResumen(): void
    {
        $this->incidenciaRegistrada = false;
    }

    /**
     * Inicia el examen: guarda el momento efectivo (`examen.iniciado_en`),
     * desde el que corre el cronómetro del título (tiempo efectivo).
     *
     * Idempotente: el segundo clic no pisa el primer inicio. Lee la columna
     * directo de la base (no desde el informe cacheado) para que, si otro
     * docente del examen compartido lo inició hace un instante, el clic
     * local no lo sobrescriba. Solo informativo: la ventana programada del
     * examen (apertura, inicio y fin) no cambia.
     */
    public function iniciarExamen(): void
    {
        $this->ejecutarAccion(function (): void {
            $examen = Examen::query()->find($this->idExamen);

            if ($examen === null) {
                throw new InvalidArgumentException('No hay examen en curso.');
            }

            if (! in_array($this->estadoAcceso(), ['registro_abierto', 'en_curso'], true)) {
                throw new InvalidArgumentException('El examen no está disponible para iniciar.');
            }

            if ($examen->iniciado_en !== null) {
                return;
            }

            $examen->iniciado_en = now();
            $examen->save();
        }, 'Examen iniciado.');
    }

    /**
     * Confirma el ingreso de un estudiante (modal M1).
     *
     * @param  string  $sis  Código SIS del estudiante.
     * @param  ?string  $hora  Hora mostrada en el modal; el servicio guarda la real.
     */
    #[On('confirmar-ingreso')]
    public function confirmarIngreso(string $sis, ?string $hora = null, $ambiente = null): void
    {
        $idAmbiente = is_numeric($ambiente) && (int) $ambiente > 0 ? (int) $ambiente : null;

        $this->ejecutarAccion(
            fn () => $this->servicioIngreso->registrar(
                $sis,
                $this->idExamen,
                $this->registradorId(),
                $this->idDocenteConfiguracion,
                $idAmbiente,
            ),
            'Ingreso registrado correctamente.',
        );
    }

    /**
     * Rechaza el ingreso de un estudiante: queda deshabilitado (M1/M3/M4).
     *
     * @param  string  $sis  Código SIS del estudiante.
     */
    #[On('rechazar-ingreso')]
    public function rechazarIngreso(string $sis): void
    {
        $this->ejecutarAccion(
            fn () => $this->servicioIngreso->rechazar(
                $sis,
                $this->idExamen,
                $this->registradorId(),
                idDocente: $this->idDocenteConfiguracion,
            ),
            'Ingreso rechazado.',
        );
    }

    /**
     * Permite el ingreso de un estudiante no habilitado (M3/M4).
     *
     * @param  string  $sis  Código SIS del estudiante.
     */
    #[On('permitir-ingreso')]
    public function permitirIngreso(string $sis): void
    {
        $this->ejecutarAccion(
            fn () => $this->servicioIngreso->permitir(
                $sis,
                $this->idExamen,
                $this->registradorId(),
                $this->idDocenteConfiguracion,
            ),
            'Ingreso permitido y estudiante habilitado.',
        );
    }

    /**
     * Registro rápido de incidencia de un estudiante de la lista (modal M5),
     * con los motivos de la vista activa (ingreso o monitor).
     *
     * @param  string  $sis  Código SIS del estudiante.
     * @param  array<int, string>  $motivos  Valores de casos de `Motivo` (uno o varios).
     * @param  ?string  $detalle  Descripción libre del hecho.
     */
    #[On('registrar-tramposo')]
    public function registrarTramposo(string $sis, array $motivos = [], ?string $detalle = null): void
    {
        $this->registrarIncidencia(new RegistroIncidenciaDTO(
            sis: $sis,
            idExamen: $this->idExamen,
            origen: $this->modoVista,
            motivos: array_values($motivos),
            detalle: $detalle,
        ));
    }

    /**
     * Registro de incidencia de un estudiante que no está en la lista del
     * examen. Si el SIS no existe en la base, se da de alta con los nombres y
     * apellidos que se escribieron (como no verificado).
     *
     * @author Valery D. Ortuno P <valerydariana98@gmail.com>
     *
     * @since  2026-10-25
     */
    #[On('registrar-no-inscrito')]
    public function registrarNoInscrito(
        string $sis,
        array $motivos = [],
        ?string $detalle = null,
        ?string $nombre = null,
        ?string $apellido = null,
    ): void {
        $this->registrarIncidencia(new RegistroIncidenciaDTO(
            sis: $sis,
            idExamen: $this->idExamen,
            origen: $this->modoVista,
            motivos: array_values($motivos),
            detalle: $detalle,
            nombre: $nombre,
            apellido: $apellido,
        ));
    }

    /**
     * Registra con RegistrarIncidenciaService y abre el modal de confirmación;
     * un dato inválido queda en el mensaje de error.
     */
    private function registrarIncidencia(RegistroIncidenciaDTO $datos): void
    {
        $this->limpiarMensajes();
        $this->incidenciaRegistrada = false;

        try {
            Validator::make(
                ['evidenciaIncidencia' => $this->evidenciaIncidencia],
                ['evidenciaIncidencia' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120']],
                [
                    'evidenciaIncidencia.image' => 'La evidencia debe ser una imagen valida.',
                    'evidenciaIncidencia.mimes' => 'La evidencia debe estar en formato JPG, PNG o WebP.',
                    'evidenciaIncidencia.max' => 'La imagen no debe superar los 5 MB.',
                ],
            )->validate();

            app(RegistrarIncidenciaService::class)->ejecutar(
                $datos,
                $this->registrador(),
                $this->idDocenteConfiguracion,
                $this->evidenciaIncidencia,
            );

            try {
                $this->servicioIngreso->rechazar(
                    $datos->sis,
                    $this->idExamen,
                    $this->registradorId(),
                    idDocente: $this->idDocenteConfiguracion,
                );
            } catch (InvalidArgumentException $e) {
                // Estudiante no inscrito: no hay fila que deshabilitar.
            } catch (ValidationException $e) {
                // No bloquear el registro ya realizado si no se puede deshabilitar.
            }
        } catch (InvalidArgumentException $e) {
            $this->mensajeError = $e->getMessage();

            return;
        } catch (ValidationException $e) {
            $this->mensajeError = (string) collect($e->errors())->flatten()->first();

            return;
        }

        $this->olvidarInformes();
        $this->dispatch('monitor-reportes-actualizar');
        $this->incidenciaRegistrada = true;
        $this->reset('evidenciaIncidencia');
        $this->busqueda = '';
        $this->pagina = 1;
        $this->filtro = 'todos';
    }

    /**
     * Renderiza el monitor dentro del layout base de la aplicación.
     *
     * El título va como sección en la vista, no con `#[Title]`, porque el
     * componente delega el layout con `->extends('layouts.app')`: Livewire
     * coloca el contenido en la sección `content` y el layout pinta el `h1`
     * con el `@yield('title')`.
     */
    public function estadoAcceso(): string
    {
        $examen = $this->examen;

        if ($examen === null) {
            return 'finalizado';
        }
        $inicio = Carbon::parse($examen->fecha.' '.$examen->hora_inicio);
        if ($examen->duracion !== null) {
            $fin = $inicio->copy()->addMinutes((int) $examen->duracion);
        } elseif ($examen->hora_fin !== null) {
            $fin = Carbon::parse($examen->fecha.' '.$examen->hora_fin);
            if ($fin->lte($inicio)) {
                $fin->addDay();
            }
        } else {
            $fin = $inicio->copy()->addMinutes(60);
        }
        $apertura = $inicio->copy()->subMinutes(15);
        $ahora = now();

        if ($ahora < $apertura) {
            return 'proximo';
        }
        if ($ahora < $inicio) {
            return 'registro_abierto';
        }
        if ($ahora <= $fin) {
            return 'en_curso';
        }

        return 'finalizado';
    }

    public function minutosParaInicio(): int
    {
        $examen = $this->examen;

        if ($examen === null) {
            return 0;
        }

        $inicio = Carbon::parse($examen->fecha.' '.$examen->hora_inicio);

        return (int) now()->diffInMinutes($inicio, false);
    }

    public function render(): View
    {
        return view('livewire.monitoreo.monitor-en-vivo')->extends('layouts.app');
    }

    /**
     * Ejecuta una acción de persistencia y deja el resultado en los mensajes.
     *
     * @param  callable(): mixed  $accion  Escritura a realizar.
     * @param  string  $exito  Mensaje de éxito.
     */
    private function ejecutarAccion(callable $accion, string $exito): void
    {
        $this->limpiarMensajes();

        try {
            $accion();
            $this->olvidarInformes();
            $this->dispatch('monitor-reportes-actualizar');
            $this->mensajeExito = $exito;
            $this->busqueda = '';
            $this->pagina = 1;
            $this->filtro = 'todos';
        } catch (InvalidArgumentException $e) {
            $this->mensajeError = $e->getMessage();
        } catch (ValidationException $e) {
            $this->mensajeError = (string) collect($e->errors())->flatten()->first();
        }
    }

    /**
     * Limpia los mensajes de la acción anterior.
     *
     * Pública (no solo de uso interno de `ejecutarAccion()`): la vista la
     * llama también desde un `setTimeout` de Alpine para que el aviso
     * "Listo" no se quede para siempre en pantalla.
     */
    public function limpiarMensajes(): void
    {
        $this->mensajeExito = '';
        $this->mensajeError = '';
    }

    /**
     * Usuario que queda como registrador de la acción.
     *
     * La ruta exige sesión; sin ella (pruebas que montan el componente solo)
     * se usa el creador del examen, en lugar del usuario por defecto que
     * tenía la página de registro de incidencias que se retiró.
     */
    private function registradorId(): int
    {
        return (int) $this->registrador()->id_usuario;
    }

    /** Usuario registrador como modelo (el servicio de incidencias lee sus roles). */
    private function registrador(): Usuario
    {
        $creador = $this->examen?->creador;

        if ($creador === null && auth()->user() === null) {
            throw new \RuntimeException('No hay examen en curso ni usuario autenticado.');
        }

        return auth()->user() ?? Usuario::query()->findOrFail((int) $creador);
    }

    private function consultaExamenesAccesibles()
    {
        $consulta = Examen::query()
            ->whereDoesntHave('cursos', fn ($cursos) => $cursos
                ->where('curso.estado', CursoEstado::Archivado->value));

        if (! auth()->check()) {
            return $consulta;
        }

        $usuario = auth()->user();
        if ($usuario->roles->contains('nombre_rol', Rol::NOMBRE_DOCENTE)) {
            return $consulta
                ->paraDocente((int) $usuario->id_usuario)
                ->where(function ($query) use ($usuario): void {
                    $query->whereHas('cursos', fn ($cursos) => $cursos
                        ->where('curso.sis_doc', $usuario->id_usuario))
                        ->orWhereExists(function ($subquery) use ($usuario): void {
                            $subquery->from('invitacion_examen_compartido')
                                ->whereColumn('invitacion_examen_compartido.id_examen', 'examen.id_examen')
                                ->where('invitacion_examen_compartido.id_docente_invitado', $usuario->id_usuario)
                                ->where('invitacion_examen_compartido.estado', 'aceptado');
                        });
                });
        }

        // Auxiliar: examenes accesibles segun la pagina actual (HU 24).
        $pagina = $this->modoVista === 'ingreso'
            ? AccesoAuxiliarService::INGRESO
            : AccesoAuxiliarService::MONITOR;

        return $consulta->whereIn(
            'id_examen',
            app(AccesoAuxiliarService::class)->idsExamenes((int) $usuario->id_usuario, $pagina)
        );
    }

    private function resolverDocenteConfiguracion(Examen $examen): int
    {
        if (auth()->check() && auth()->user()->roles->contains('nombre_rol', Rol::NOMBRE_DOCENTE)) {
            return (int) auth()->id();
        }

        if (auth()->check()) {
            // Docente del curso que tiene asignado o quien lo asigno al examen.
            $docente = app(AccesoAuxiliarService::class)
                ->docenteConfiguracion((int) auth()->id(), (int) $examen->id_examen);

            if ($docente !== null) {
                return $docente;
            }
        }

        return (int) $examen->creador;
    }

    /**
     * Examen accesible abierto ahora: primero uno que ya esta en curso; si no
     * hay, uno en sus 15 min previos al inicio. Asi, con dos examenes seguidos
     * (uno termina a las 14:00 y el otro empieza a las 14:00), el siguiente no
     * se adelanta mientras el primero sigue en curso. Null si no hay ninguno.
     */
    private function examenAbiertoAhora(): ?Examen
    {
        $ahora = now();
        $porAbrir = null;

        foreach ($this->consultaExamenesAccesibles()->get() as $candidato) {
            [$apertura, $inicio, $fin] = $this->ventanaDe($candidato);

            if ($ahora->between($inicio, $fin)) {
                return $candidato;
            }

            if ($porAbrir === null && $ahora->between($apertura, $inicio)) {
                $porAbrir = $candidato;
            }
        }

        return $porAbrir;
    }

    /**
     * Apertura (15 min antes), inicio y fin de un examen.
     *
     * @return array{0: Carbon, 1: Carbon, 2: Carbon}
     */
    private function ventanaDe(Examen $examen): array
    {
        $inicio = Carbon::parse($examen->fecha.' '.$examen->hora_inicio);
        $fin = $examen->duracion !== null
            ? $inicio->copy()->addMinutes((int) $examen->duracion)
            : ($examen->hora_fin !== null
                ? Carbon::parse($examen->fecha.' '.$examen->hora_fin)->addDays(
                    Carbon::parse($examen->fecha.' '.$examen->hora_fin)->lte($inicio) ? 1 : 0
                )
                : $inicio->copy()->addMinutes(60));

        return [$inicio->copy()->subMinutes(15), $inicio, $fin];
    }

    /**
     * Mientras no hay examen abierto (lo llama `wire:poll` cada 30 s): con una
     * sola consulta revisa si alguno de los examenes del usuario ya entro en su
     * horario (15 min antes del inicio). Si es asi, el monitor lo toma y se
     * dibuja; si no, no se redibuja nada.
     */
    public function verificarApertura(): void
    {
        $examen = $this->examenAbiertoAhora();

        if ($examen === null) {
            $this->skipRender();

            return;
        }

        $this->tomarExamen($examen);
    }

    /**
     * Pasa el monitor a otro examen y limpia lo que dependia del anterior.
     */
    private function tomarExamen(Examen $examen): void
    {
        $habilidad = $this->modoVista === 'ingreso' ? 'ingresar' : 'monitorear';
        Gate::authorize($habilidad, $examen);

        $this->idExamen = (int) $examen->id_examen;
        $this->idDocenteConfiguracion = $this->resolverDocenteConfiguracion($examen);
        $this->firmaCambios = '';
        $this->pagina = 1;
        Cache::forget($this->claveCacheInforme());
        unset($this->informe, $this->examen);
    }

    /**
     * Tiempo real (lo llama `wire:poll` cada 5 s). Con una sola consulta
     * liviana compara la huella del examen con la anterior: si nadie registró
     * nada, no se redibuja; si hubo un ingreso, una incidencia o un cambio de
     * estado (de cualquier usuario), limpia el informe cacheado y la lista se
     * vuelve a armar con los datos nuevos.
     */
    public function verificarCambios(): void
    {
        if ($this->idExamen === 0) {
            $this->skipRender();

            return;
        }

        // Si el examen ya termino, pasa al siguiente abierto (si lo hay) o se
        // redibuja mostrando que no hay examen en curso.
        $actual = Examen::query()->find($this->idExamen, ['id_examen', 'fecha', 'hora_inicio', 'duracion']);
        if ($actual === null || now()->gt($this->ventanaDe($actual)[2])) {
            $siguiente = $this->examenAbiertoAhora();
            if ($siguiente !== null && (int) $siguiente->id_examen !== $this->idExamen) {
                $this->tomarExamen($siguiente);
            } else {
                $this->olvidarInformes();
                unset($this->informe, $this->examen);
            }

            return;
        }

        $firma = $this->firmaExamen();

        if ($firma === $this->firmaCambios) {
            $this->skipRender();

            return;
        }

        $this->firmaCambios = $firma;
        $this->olvidarInformes();
        unset($this->informe);
        $this->dispatch('monitor-reportes-actualizar');
    }

    /**
     * Huella del examen: cantidad y último id de ingresos e incidencias,
     * última modificación de las habilitaciones y el inicio efectivo
     * (`examen.iniciado_en`). Cambia con cualquier registro nuevo, cambio
     * de estado o cuando alguien presiona «Iniciar examen».
     */
    private function firmaExamen(): string
    {
        $fila = DB::selectOne(
            "select (select count(*) || '.' || coalesce(max(id_ingreso), 0) from registro_asistencia where id_examen = ?) as ingresos,"
            ." (select count(*) || '.' || coalesce(max(id_registro), 0) from central_riesgo where id_examen = ?) as incidencias,"
            ." (select count(*) || '.' || coalesce(cast(max(fecha_modificacion) as varchar), '') from estudiante_examen where id_examen = ?) as estados,"
            ." (select coalesce(cast(iniciado_en as varchar), '') from examen where id_examen = ?) as inicio",
            [$this->idExamen, $this->idExamen, $this->idExamen, $this->idExamen],
        );

        return $fila->ingresos.'|'.$fila->incidencias.'|'.$fila->estados.'|'.$fila->inicio;
    }

    /**
     * Limpia el informe cacheado de todos los docentes del examen: en un
     * examen compartido todos ven a los mismos estudiantes, asi que una accion
     * de uno debe verse en el monitor de los demas.
     */
    private function olvidarInformes(): void
    {
        $docentes = DB::table('configuracion_examen_docente')
            ->where('id_examen', $this->idExamen)
            ->pluck('id_docente')
            ->push($this->idDocenteConfiguracion)
            ->unique();

        foreach ($docentes as $idDocente) {
            Cache::forget(self::CACHE_INFORME_PREFIJO.$this->idExamen.'.docente.'.$idDocente);
        }
    }

    private function claveCacheInforme(): string
    {
        return self::CACHE_INFORME_PREFIJO.$this->idExamen.'.docente.'.$this->idDocenteConfiguracion;
    }
}

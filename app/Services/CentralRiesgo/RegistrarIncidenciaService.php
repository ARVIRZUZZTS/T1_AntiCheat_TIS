<?php

/**
 * @file    RegistrarIncidenciaService.php
 *
 * @author  Valery D. Ortuno P <valerydariana98@gmail.com>
 *
 * @updated 2026-11-22
 * @updated 2026-12-08
 *
 * Registra incidencias desde el monitor (HU 5), incluidas las de no inscritos.
 * El rol determina el estado y se admiten varios motivos según el origen.
 * Los estudiantes nuevos requieren SIS de nueve dígitos y quedan sin verificar.
 *
 * @changelog
 * - [Valery D. Ortuno P] Registro, motivos múltiples y exámenes compartidos.
 * - 2026-12-08  [Valery D. Ortuno P]  fix: desde Ingreso el estado tambien
 *   depende del rol (docente: tramposo confirmado; auxiliar: sospechoso en
 *   revision); antes todo lo de Ingreso quedaba como sospechoso.
 */

namespace App\Services\CentralRiesgo;

use App\Enums\Motivo;
use App\Enums\TipoInfraccion;
use App\Models\CentralRiesgo;
use App\Models\Estudiante;
use App\Models\EstudianteExamen;
use App\Models\Examen;
use App\Models\Rol;
use App\Models\Usuario;
use App\Services\Notificacion\NotificacionService;
use App\Support\DTO\RegistroIncidenciaDTO;
use App\Support\EvidenciaImagen;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RegistrarIncidenciaService
{
    /** Tope de caracteres de la descripción del hecho. */
    public const DESCRIPCION_MAXIMO = 300;

    /** Tope de tamaño de la imagen de evidencia, en bytes (5 MB). */
    public const EVIDENCIA_MAX_BYTES = 5 * 1024 * 1024;

    /** Tope de caracteres de nombres y de apellidos (columnas de `estudiante`). */
    public const NOMBRE_MAXIMO = 50;

    /** SIS escrito: solo dígitos, como mucho 9. */
    private const PATRON_SIS = '/^\d{1,9}$/';

    /** SIS de un estudiante que se da de alta: 9 dígitos, sí o sí. */
    private const PATRON_SIS_NUEVO = '/^\d{9}$/';

    /** Mensaje de SIS inválido, igual para los dos casos. */
    public const MENSAJE_SIS = 'Ingrese un codigo SIS valido (9 digitos).';

    /** Nombres y apellidos: letras (con tildes y ñ) y espacios. */
    private const PATRON_NOMBRE = '/^[\p{L} ]+$/u';

    public function __construct(
        private readonly NotificacionService $notificaciones,
        private readonly \App\Services\Curso\AsegurarCursoEditableService $editable,
        private readonly \App\Services\Bitacora\RegistrarBitacoraService $bitacora,
    ) {}

    /**
     * Valida y registra la incidencia.
     *
     * @param  RegistroIncidenciaDTO  $datos  Lo que se llenó en el modal.
     * @param  Usuario  $registrador  Docente o auxiliar que registra.
     * @param  int  $idDocente  Docente cuya configuración del examen sigue el monitor.
     *
     * @return CentralRiesgo  Incidencia registrada.
     *
     * @throws InvalidArgumentException  Si un dato no es válido (mensaje para mostrar).
     *
     * @author Valery D. Ortuno P <valerydariana98@gmail.com>
     * @since  2026-10-25
     */
    public function ejecutar(
        RegistroIncidenciaDTO $datos,
        Usuario $registrador,
        int $idDocente,
        ?UploadedFile $evidencia = null,
    ): CentralRiesgo
    {
        $examen = Examen::query()->findOrFail($datos->idExamen);
        $this->editable->asegurarExamenEditable($examen, 'examen');

        $sis = trim($datos->sis);
        $motivos = $this->validarMotivos($datos);
        $detalle = $this->validarDetalle($motivos, $datos->detalle);

        if (preg_match(self::PATRON_SIS, $sis) !== 1) {
            throw new InvalidArgumentException(self::MENSAJE_SIS);
        }

        $evidenciaLeida = $this->prepararEvidencia($evidencia);
        $esAuxiliar = self::esAuxiliar($registrador);

        $registro = DB::transaction(function () use ($datos, $sis, $motivos, $detalle, $registrador, $idDocente, $esAuxiliar, $evidenciaLeida): CentralRiesgo {
            $estudiante = $this->estudianteConInscripcion($sis, $datos->idExamen, $idDocente)
                ?? $this->altaNoVerificado($sis, $datos);
            $idInscripcion = $estudiante->getAttribute('inscripcion_id');
            $idCursoInscripcion = $estudiante->getAttribute('inscripcion_curso');

            if (DB::getDriverName() === 'pgsql') {
                DB::statement('LOCK TABLE central_riesgo IN EXCLUSIVE MODE');
            }

            $incidencia = CentralRiesgo::create([
                'id_registro' => (int) CentralRiesgo::query()->max('id_registro') + 1,
                'sis_estudiante' => $estudiante->sis_estudiante,
                'id_examen' => $datos->idExamen,
                'id_curso' => $idCursoInscripcion !== null
                    ? (int) $idCursoInscripcion
                    : $this->cursoDelRegistrador($registrador, $datos->idExamen, $esAuxiliar),
                'id_estudiante_examen' => $idInscripcion !== null ? (int) $idInscripcion : null,
                'id_registrador' => $registrador->id_usuario,
                'detalle_motivo' => $detalle,
                'fecha_registro' => now(),
                // Docente: confirmado (tramposo). Auxiliar: en revision
                // (sospechoso). Igual desde Ingreso y desde Monitor (HU 5).
                'tipo_infraccion' => $esAuxiliar
                    ? TipoInfraccion::Sospechoso->value
                    : TipoInfraccion::Tramposo->value,
            ]);

            MotivosIncidencia::guardar($incidencia->id_registro, $motivos);

            if ($evidenciaLeida !== null) {
                $creada = now();

                if (DB::getDriverName() === 'pgsql') {
                    DB::insert(
                        "insert into central_riesgo_evidencia (id_registro, contenido, mime_type, nombre_archivo, created_at) values (?, decode(?, 'base64'), ?, ?, ?)",
                        [$incidencia->id_registro, base64_encode($evidenciaLeida['contenido']), $evidenciaLeida['mime'], $evidenciaLeida['nombre'], $creada],
                    );
                } else {
                    DB::table('central_riesgo_evidencia')->insert([
                        'id_registro' => $incidencia->id_registro,
                        'contenido' => $evidenciaLeida['contenido'],
                        'mime_type' => $evidenciaLeida['mime'],
                        'nombre_archivo' => $evidenciaLeida['nombre'],
                        'created_at' => $creada,
                    ]);
                }
            }

            // Las notificaciones leen el estudiante de la incidencia: ya lo
            // tenemos, así que no hace falta otra consulta.
            return $incidencia->setRelation('estudiante', $estudiante);
        });

        // El detalle cacheado también contiene evidencia_url. Invalidarlo tras
        // persistir la incidencia evita conservar un detalle anterior sin foto.
        CacheCentralRiesgo::invalidar();

        // El servicio de notificaciones decide qué aviso aplica: "Posible
        // tramposo" al docente del curso si lo reporta un auxiliar (HU 12), o
        // "Ingresado a la central" a sus docentes si queda como tramposo (HU 6).
        $this->notificaciones->notificarPosibleTramposo($registro);
        $this->notificaciones->notificarCentralRiesgo($registro);

        // Bitácora: un registro directo como "tramposo" (lo hace un docente) ya
        // ingresa al estudiante a la central de riesgos. El caso "sospechoso"
        // del auxiliar aún no entra: su bitácora se escribe al confirmarlo
        // (ResolverIncidenciaService).
        if ($registro->tipo_infraccion === TipoInfraccion::Tramposo) {
            $estudiante = $registro->estudiante;
            $nombre = $estudiante !== null
                ? trim(((string) $estudiante->nombre_estudiante).' '.((string) $estudiante->apellido_estudiante))
                : (string) $registro->sis_estudiante;

            $this->bitacora->registrar(
                \App\Services\Bitacora\RegistrarBitacoraService::ESTUDIANTE_CENTRAL_RIESGO,
                $registrador,
                'estudiante',
                $registro->sis_estudiante,
                "Estudiante ingresado a la central de riesgo: {$nombre} (SIS {$registro->sis_estudiante}).",
            );
        }

        return $registro;
    }

    /**
     * Valida y lee la imagen de evidencia antes de abrir la transacción.
     *
     * @return ?array{contenido: string, mime: string, nombre: string}
     *
     * @throws InvalidArgumentException  Si la imagen no es válida, supera el tope o no se puede leer.
     */
    private function prepararEvidencia(?UploadedFile $evidencia): ?array
    {
        if ($evidencia === null) {
            return null;
        }

        if (! $evidencia->isValid()) {
            throw new InvalidArgumentException('La evidencia debe ser una imagen valida.');
        }

        $tamano = $evidencia->getSize();
        if ($tamano === false) {
            throw new InvalidArgumentException('No se pudo leer la imagen de evidencia.');
        }

        if ($tamano > self::EVIDENCIA_MAX_BYTES) {
            throw new InvalidArgumentException('La imagen no debe superar los 5 MB.');
        }

        $mime = EvidenciaImagen::normalizarMime($evidencia->getMimeType());
        if ($mime === null) {
            throw new InvalidArgumentException('La evidencia debe estar en formato JPG, PNG o WebP.');
        }

        $ruta = $evidencia->getRealPath();
        if ($ruta === false) {
            throw new InvalidArgumentException('No se pudo leer la imagen de evidencia.');
        }

        $contenido = file_get_contents($ruta);
        if (! is_string($contenido) || $contenido === '') {
            throw new InvalidArgumentException('No se pudo leer la imagen de evidencia.');
        }

        $nombre = basename($evidencia->getClientOriginalName());
        if ($nombre === '' || $nombre === '.' || $nombre === '..') {
            $nombre = 'evidencia';
        }

        $nombre = mb_substr($nombre, 0, 255);

        return [
            'contenido' => $contenido,
            'mime' => $mime,
            'nombre' => $nombre,
        ];
    }

    /**
     * Indica si el usuario registra como auxiliar (sin rol docente).
     *
     * @param  Usuario  $usuario  Registrador.
     *
     * @return bool  Si su incidencia queda como sospechoso (en revisión).
     *
     * @author Valery D. Ortuno P <valerydariana98@gmail.com>
     * @since  2026-10-25
     */
    public static function esAuxiliar(Usuario $usuario): bool
    {
        $roles = $usuario->roles->pluck('nombre_rol');

        return $roles->contains(Rol::NOMBRE_AUXILIAR) && ! $roles->contains(Rol::NOMBRE_DOCENTE);
    }

    /**
     * Al menos un motivo y todos de la lista del origen.
     *
     * @return list<Motivo>  Los motivos elegidos, sin repetir y en el orden del enum.
     *
     * @throws InvalidArgumentException  Si no hay motivos o alguno no es de la lista del origen.
     */
    private function validarMotivos(RegistroIncidenciaDTO $datos): array
    {
        $permitidos = match ($datos->origen) {
            RegistroIncidenciaDTO::ORIGEN_INGRESO => Motivo::paraIngreso(),
            RegistroIncidenciaDTO::ORIGEN_MONITOR => Motivo::paraMonitor(),
            default => throw new InvalidArgumentException('Origen de la incidencia no valido.'),
        };

        if ($datos->motivos === []) {
            throw new InvalidArgumentException('Seleccione al menos un motivo.');
        }

        foreach ($datos->motivos as $valor) {
            $motivo = Motivo::tryFrom((string) $valor);

            if ($motivo === null || ! in_array($motivo, $permitidos, true)) {
                throw new InvalidArgumentException('Seleccione motivos de la lista.');
            }
        }

        return Motivo::lista($datos->motivos);
    }

    /**
     * @return ?string  La descripción sin espacios sobrantes, o null si quedó vacía.
     *
     * @param  list<Motivo>  $motivos  Motivos ya validados.
     *
     * @throws InvalidArgumentException  Si supera el tope o falta con el motivo "Otro".
     */
    private function validarDetalle(array $motivos, ?string $detalle): ?string
    {
        $detalle = trim((string) $detalle);

        if (mb_strlen($detalle) > self::DESCRIPCION_MAXIMO) {
            throw new InvalidArgumentException('La descripcion no debe superar los '.self::DESCRIPCION_MAXIMO.' caracteres.');
        }

        if (in_array(Motivo::Otro, $motivos, true) && $detalle === '') {
            throw new InvalidArgumentException('Describa el hecho cuando el motivo es Otro.');
        }

        return $detalle === '' ? null : $detalle;
    }

    /**
     * El estudiante con su inscripción en el examen, en una sola consulta: la
     * inscripción viaja como `inscripcion_id` e `inscripcion_curso`, null si
     * no está inscrito. En un examen compartido vale la de cualquier curso del
     * examen (control de aula, HU 132); si está en dos, se prefiere la del
     * docente cuya configuración se usa.
     *
     * @return ?Estudiante  Null si el SIS no está en la base.
     */
    private function estudianteConInscripcion(string $sis, int $idExamen, int $idDocente): ?Estudiante
    {
        $inscripcion = fn (string $columna) => EstudianteExamen::query()
            ->select($columna)
            ->whereColumn('estudiante_examen.sis_estudiante', 'estudiante.sis_estudiante')
            ->where('estudiante_examen.id_examen', $idExamen)
            ->orderByRaw(
                'case when exists (select 1 from configuracion_examen_docente ced'
                .' where ced.id_configuracion_examen = estudiante_examen.id_configuracion_examen'
                .' and ced.id_docente = ?) then 0 else 1 end',
                [$idDocente],
            )
            ->orderBy('estudiante_examen.id_estudiante_examen')
            ->limit(1);

        return Estudiante::query()
            ->select('estudiante.*')
            ->addSelect([
                'inscripcion_id' => $inscripcion('id_estudiante_examen'),
                'inscripcion_curso' => $inscripcion('id_curso'),
            ])
            ->whereKey($sis)
            ->first();
    }

    /**
     * Da de alta al estudiante que no estaba en la base con los datos que dio.
     * Queda como no verificado y sin curso: no aparece en las listas de curso.
     *
     * @throws InvalidArgumentException  Si el SIS no tiene 9 dígitos o faltan o no son válidos los nombres o apellidos.
     */
    private function altaNoVerificado(string $sis, RegistroIncidenciaDTO $datos): Estudiante
    {
        if (preg_match(self::PATRON_SIS_NUEVO, $sis) !== 1) {
            throw new InvalidArgumentException(self::MENSAJE_SIS);
        }

        $nombre = $this->validarNombre($datos->nombre, 'los nombres');
        $apellido = $this->validarNombre($datos->apellido, 'los apellidos');

        return Estudiante::query()->create([
            'sis_estudiante' => $sis,
            'nombre_estudiante' => $nombre,
            'apellido_estudiante' => $apellido,
            'carrera' => null,
            'verificado' => false,
        ]);
    }

    /**
     * @throws InvalidArgumentException  Si el texto está vacío, es muy largo o trae otros caracteres.
     */
    private function validarNombre(?string $texto, string $campo): string
    {
        $texto = preg_replace('/\s+/u', ' ', trim((string) $texto));

        if ($texto === '') {
            throw new InvalidArgumentException('El estudiante no esta registrado: ingrese '.$campo.'.');
        }

        if (mb_strlen($texto) > self::NOMBRE_MAXIMO || preg_match(self::PATRON_NOMBRE, $texto) !== 1) {
            throw new InvalidArgumentException('Revise '.$campo.': solo letras, hasta '.self::NOMBRE_MAXIMO.' caracteres.');
        }

        return $texto;
    }

    /**
     * Primer curso del registrador en el examen, para un estudiante que no
     * está inscrito en él. Si no se encuentra ninguno, el primer curso del
     * examen, para que la incidencia nunca quede sin curso.
     *
     * @return ?int  id_curso, o null si el examen no tiene cursos.
     */
    private function cursoDelRegistrador(Usuario $registrador, int $idExamen, bool $esAuxiliar): ?int
    {
        $consulta = DB::table('examen_curso as ec')
            ->where('ec.id_examen', $idExamen)
            ->orderBy('ec.id_curso');

        $propio = $esAuxiliar
            ? (clone $consulta)
                ->join('auxiliar_curso as ac', 'ac.id_curso', '=', 'ec.id_curso')
                ->where('ac.id_auxiliar', $registrador->id_usuario)
                ->value('ec.id_curso')
            : (clone $consulta)
                ->join('curso as c', 'c.id_curso', '=', 'ec.id_curso')
                ->where('c.sis_doc', $registrador->id_usuario)
                ->value('ec.id_curso');

        $idCurso = $propio ?? $consulta->value('ec.id_curso');

        return $idCurso === null ? null : (int) $idCurso;
    }
}

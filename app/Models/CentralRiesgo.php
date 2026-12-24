<?php

/**
 * @file    CentralRiesgo.php
 *
 * @author  Diego Tejerina <josediegotejerinamolina@gmail.com>
 *
 * @updated 2026-11-07
 *
 * Modelo de incidencias de la central de riesgos.
 * El estado se deriva del tipo y los cambios invalidan la caché.
 *
 * @changelog
 * - [T1] Modelo, relaciones e identificador asignado por la aplicación.
 * - [Diego Tejerina, OchoaCesar] Ajustes iniciales de revisión de incidencias.
 * - [Valery D. Ortuno P] Caché, estado derivado y motivos múltiples.
 */

namespace App\Models;

use App\Enums\TipoInfraccion;
use App\Services\CentralRiesgo\CacheCentralRiesgo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id_registro
 * @property string $sis_estudiante
 * @property int $id_examen
 * @property ?int $id_curso
 * @property int $id_registrador
 * @property ?string $detalle_motivo
 * @property Carbon $fecha_registro
 * @property TipoInfraccion $tipo_infraccion
 * @property ?int $id_estudiante_examen
 */
class CentralRiesgo extends Model
{
    protected $table = 'central_riesgo';

    protected $primaryKey = 'id_registro';

    public $timestamps = false;

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'id_registro',
        'sis_estudiante',
        'id_examen',
        'id_curso',
        'id_registrador',
        'detalle_motivo',
        'fecha_registro',
        'tipo_infraccion',
        'id_estudiante_examen',
    ];

    protected function casts(): array
    {
        return [
            'fecha_registro' => 'datetime',
            'tipo_infraccion' => TipoInfraccion::class,
        ];
    }

    /**
     * Invalida la caché de la central de riesgos en cada escritura.
     *
     * El alta, la confirmación y el descarte pasan por Eloquent, así que subir
     * la versión acá es lo que garantiza que la pantalla cacheada se vea al
     * instante y nunca con datos viejos.
     */
    protected static function booted(): void
    {
        static::saved(static fn () => CacheCentralRiesgo::invalidar());
        static::deleted(static fn () => CacheCentralRiesgo::invalidar());
    }

    /**
     * Estudiante sobre el que se registró la incidencia.
     *
     * @return BelongsTo<Estudiante, $this>
     */
    public function estudiante(): BelongsTo
    {
        return $this->belongsTo(Estudiante::class, 'sis_estudiante', 'sis_estudiante');
    }

    /**
     * Examen en el que se observó la incidencia, del que se deriva la materia.
     *
     * @return BelongsTo<Examen, $this>
     */
    public function examen(): BelongsTo
    {
        return $this->belongsTo(Examen::class, 'id_examen');
    }

    /** @return BelongsTo<Usuario, $this> */
    public function registrador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_registrador', 'id_usuario');
    }

    /**
     * Curso elegido para la incidencia cuando el examen se comparte entre varios
     * cursos. Es nullable: los exámenes de un solo curso no lo necesitan y las
     * incidencias viejas no lo tienen.
     *
     * @return BelongsTo<Curso, $this>
     */
    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class, 'id_curso', 'id_curso');
    }

    public function inscripcion(): BelongsTo
    {
        return $this->belongsTo(EstudianteExamen::class, 'id_estudiante_examen');
    }

    /** @return HasOne<CentralRiesgoEvidencia, $this> */
    public function evidencia(): HasOne
    {
        return $this->hasOne(CentralRiesgoEvidencia::class, 'id_registro', 'id_registro');
    }

    public function scopeDelDocente(Builder $query, int $idDocente): Builder
    {
        return $query->whereHas('curso', fn (Builder $curso): Builder => $curso
            ->where('sis_doc', $idDocente));
    }

    /**
     * Agrega el número de incidencia del estudiante: 1 la primera vez que
     * entra a la central de riesgos, 2 la segunda, y así. Cuenta sus
     * incidencias `tramposo` (las que están en la central) registradas hasta
     * esta, en orden de registro (el id desempata dos del mismo instante).
     *
     * Es una subconsulta sobre toda la tabla, así que el número no cambia con
     * los filtros de la consulta (alcance, búsqueda u orden). En una
     * incidencia sospechosa, que todavía no está en la central, cuenta solo
     * las anteriores: quien la muestre debe ignorarlo.
     *
     * @param  Builder<CentralRiesgo>  $query  Consulta con `central_riesgo` sin alias.
     * @param  string  $alias  Columna en la que llega el número.
     *
     * @author Valery D. Ortuno P <valerydariana98@gmail.com>
     *
     * @since  2026-11-07
     */
    public function scopeConNumeroIncidencia(Builder $query, string $alias = 'numero_incidencia'): Builder
    {
        return $query->selectRaw(
            '(select count(*) from central_riesgo as previa'
            .' where previa.sis_estudiante = central_riesgo.sis_estudiante'
            .' and previa.tipo_infraccion = ?'
            .' and (previa.fecha_registro < central_riesgo.fecha_registro'
            .' or (previa.fecha_registro = central_riesgo.fecha_registro'
            .' and previa.id_registro <= central_riesgo.id_registro))) as '.$alias,
            [TipoInfraccion::Tramposo->value],
        );
    }

    /**
     * Materia de la incidencia.
     *
     * Si se guardó el curso elegido (`id_curso`) se usa ese; si no, se cae al
     * primer curso del examen con la cadena
     * `id_examen -> examen_curso -> curso.nombre_curso`. Se prefiere el curso
     * guardado porque un examen puede compartirse entre varios cursos y el
     * primero no tiene por qué ser el que la persona eligió.
     *
     * Devuelve null en vez de fallar cuando no hay ni curso elegido ni curso
     * asignado al examen, porque es un dato que se puede auditar después sin
     * perder la incidencia.
     *
     * @return ?string Nombre del curso, o null si no se puede resolver.
     */
    public function materia(): ?string
    {
        if ($this->id_curso !== null) {
            $curso = $this->curso;

            if ($curso !== null) {
                return $curso->nombre_curso;
            }
        }

        return $this->examen?->cursos->sortBy('id_curso')->first()?->nombre_curso;
    }
}

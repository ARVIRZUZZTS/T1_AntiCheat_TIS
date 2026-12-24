<?php

/**
 * @file    Examen.php
 *
 * @author  Diego Tejerina <josediegotejerinamolina@gmail.com>
 *
 * @updated 2026-10-05
 * @updated 2026-12-23
 *
 * Modelo de examen y sus relaciones. La hora final se deriva del inicio y la duración.
 *
 * @changelog
 * - [T1, OchoaCesar] Modelo inicial y relación de asistencia.
 * - [Diego Tejerina] Propiedades y relación con cursos.
 * - [Alex Candia] Relaciones de examen y hora final derivada.
 * - 2026-12-23  [OchoaCesar]  feat: `iniciado_en`, inicio efectivo del
 *   cronómetro del monitor (NULL mientras nadie presione «Iniciar examen»).
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id_examen
 * @property ?string $nombre_examen
 * @property ?string $fecha
 * @property ?string $hora_inicio
 * @property ?string $hora_fin Hora derivada (inicio + duración); no es columna.
 * @property ?int $duracion
 * @property int $creador
 * @property ?int $tipo_examen
 * @property Carbon|null $iniciado_en Momento en que se presionó «Iniciar examen»; NULL si nadie lo inició.
 */
class Examen extends Model
{
    protected $table = 'examen';

    protected $primaryKey = 'id_examen';

    public $timestamps = false;

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'id_examen',
        'nombre_examen',
        'fecha',
        'hora_inicio',
        'duracion',
        'creador',
        'tipo_examen',
        'iniciado_en',
    ];

    protected function casts(): array
    {
        return [
            'iniciado_en' => 'datetime',
        ];
    }

    public function scopeParaDocente(Builder $query, int $idDocente): Builder
    {
        return $query->whereHas(
            'configuracionesDocentes',
            fn (Builder $configuraciones): Builder => $configuraciones->where('id_docente', $idDocente)
        );
    }

    /**
     * Hora de fin derivada: la de inicio más la duración.
     *
     * No se lee de la base porque la columna ya no existe: se construye con
     * Carbon a partir de `hora_inicio`, que suma los minutos y, si el examen
     * cruza la medianoche, avanza al día siguiente. Devuelve null cuando falta
     * la hora de inicio o la duración.
     */
    public function getHoraFinAttribute(): ?string
    {
        if ($this->hora_inicio === null || $this->duracion === null) {
            return null;
        }

        return Carbon::parse('2000-01-01 '.$this->hora_inicio)
            ->addMinutes((int) $this->duracion)
            ->format('H:i:s');
    }

    /** @return BelongsToMany<Curso, $this> */
    public function cursos(): BelongsToMany
    {
        return $this->belongsToMany(
            Curso::class,
            'examen_curso',
            'id_examen',
            'id_curso'
        );
    }

    /** @return HasMany<EstudianteExamen, $this> */
    public function estudianteExamenes(): HasMany
    {
        return $this->hasMany(EstudianteExamen::class, 'id_examen');
    }

    /**
     * Alias de estudianteExamenes(), con el nombre que ya usa la feature
     * #28 (lista de estudiantes por materia). Se mantienen los dos nombres
     * para no romper ese código ya mergeado a dev; unificar en una limpieza
     * posterior.
     *
     * @return HasMany<EstudianteExamen, $this>
     */
    public function inscripciones(): HasMany
    {
        return $this->hasMany(EstudianteExamen::class, 'id_examen');
    }

    /** @return HasMany<RegistroAsistencia, $this> */
    public function registrosAsistencia(): HasMany
    {
        return $this->hasMany(RegistroAsistencia::class, 'id_examen');
    }

    /** @return HasMany<CentralRiesgo, $this> */
    public function incidencias(): HasMany
    {
        return $this->hasMany(CentralRiesgo::class, 'id_examen');
    }

    /**
     * Tipo de examen del catálogo (`tipo_examen`). La clave foránea se pasa
     * explícita porque el nombre de la relación es `tipoExamen`: si se dejara
     * que Eloquent la dedujera, buscaría la columna `tipo_examen_id`, que no
     * existe en el esquema.
     *
     * @return BelongsTo<TipoExamen, $this>
     */
    public function tipoExamen(): BelongsTo
    {
        return $this->belongsTo(TipoExamen::class, 'tipo_examen');
    }

    /** @return BelongsTo<Usuario, $this> */
    public function docenteCreador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'creador', 'id_usuario');
    }

    /** @return HasMany<InvitacionExamenCompartido, $this> */
    public function invitaciones(): HasMany
    {
        return $this->hasMany(InvitacionExamenCompartido::class, 'id_examen', 'id_examen');
    }

    public function configuracionesDocentes(): HasMany
    {
        return $this->hasMany(ConfiguracionExamenDocente::class, 'id_examen', 'id_examen');
    }

    public function configuracionDe(int $idDocente): ?ConfiguracionExamenDocente
    {
        return $this->configuracionesDocentes()->where('id_docente', $idDocente)->first();
    }

    /** @return BelongsToMany<Ambiente, $this> */
    public function ambientes(): BelongsToMany
    {
        return $this->belongsToMany(
            Ambiente::class,
            'examen_ambiente',
            'id_examen',
            'id_ambiente'
        );
    }

    /** @return BelongsToMany<Norma, $this> */
    public function normas(): BelongsToMany
    {
        return $this->belongsToMany(
            Norma::class,
            'examen_norma',
            'id_examen',
            'id_norma'
        );
    }

    /**
     * Material del catálogo que se permite. La tabla puente llama a la FK
     * `id_material_permitido`, no `id_material`, así que va explícita.
     *
     * @return BelongsToMany<Material, $this>
     */
    public function materialesPermitidos(): BelongsToMany
    {
        return $this->belongsToMany(
            Material::class,
            'examen_material_permitido',
            'id_examen',
            'id_material_permitido'
        );
    }

    /** @return HasMany<MaterialPersonalizado, $this> */
    public function materialesPersonalizados(): HasMany
    {
        return $this->hasMany(MaterialPersonalizado::class, 'id_examen');
    }

    /** @return HasMany<NormaPersonalizada, $this> */
    public function normasPersonalizadas(): HasMany
    {
        return $this->hasMany(NormaPersonalizada::class, 'id_examen');
    }
}

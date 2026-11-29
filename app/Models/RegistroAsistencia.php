<?php

/**
 * @file    RegistroAsistencia.php
 *
 * @author  Diego Tejerina <josediegotejerinamolina@gmail.com>
 *
 * @created 2026-09-24
 *
 * @updated 2026-09-28
 *
 * @description
 * Modelo Eloquent de la tabla `registro_asistencia`: mapea el ingreso de un
 * estudiante a un examen, con la hora de ingreso y el usuario que lo registró,
 * como puente entre el estudiante y la central de riesgos.
 *
 * @changelog
 * - 2026-09-24  [T1]         feat: creación inicial del modelo.
 * - 2026-09-25  [OchoaCesar] feat: creación inicial del modelo.
 * - 2026-09-25  [OchoaCesar] feat: agregar id_registrador y relación registrador().
 * - 2026-09-26  [Diego Tejerina] feat: anotaciones @property y relación centralRiesgos().
 * - 2026-09-26  [T1]         fix: resolver conflicto de merge sin resolver
 *   dejado en dev por el commit e4ea2fd (marcadores <<<<<<< sin quitar).
 * - 2026-09-28  [T1]         fix: resolver conflictos de merge al integrar
 *   dev en feature/28 (#28): el @property de id_registrador y el owner key de
 *   registrador() quedan como los define el esquema (NOT NULL / id_usuario).
 *
 * @see  Estudiante
 * @see  Examen
 * @see  Usuario
 * @see  CentralRiesgo
 */

namespace App\Models;

use App\Models\Ambiente;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id_ingreso
 * @property ?string $hora_ingreso
 * @property int $id_examen
 * @property string $id_estudiante
 * @property int $id_registrador
 * @property ?int $id_estudiante_examen
 * @property ?int $id_ambiente
 */
class RegistroAsistencia extends Model
{
    protected $table = 'registro_asistencia';

    protected $primaryKey = 'id_ingreso';

    public $timestamps = false;

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'id_ingreso',
        'hora_ingreso',
        'id_examen',
        'id_estudiante',
        'id_registrador',
        'id_estudiante_examen',
        'id_ambiente',
    ];

    /** @return BelongsTo<Estudiante, $this> */
    public function estudiante(): BelongsTo
    {
        return $this->belongsTo(Estudiante::class, 'id_estudiante', 'sis_estudiante');
    }

    /** @return BelongsTo<Examen, $this> */
    public function examen(): BelongsTo
    {
        return $this->belongsTo(Examen::class, 'id_examen');
    }

    /** @return BelongsTo<Usuario, $this> */
    public function registrador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_registrador', 'id_usuario');
    }

    /** @return HasMany<CentralRiesgo, $this> */
    public function centralRiesgos(): HasMany
    {
        return $this->hasMany(CentralRiesgo::class, 'id_ingreso');
    }

    public function inscripcion(): BelongsTo
    {
        return $this->belongsTo(EstudianteExamen::class, 'id_estudiante_examen');
    }

    /** @return BelongsTo<Ambiente, $this> */
    public function ambiente(): BelongsTo
    {
        return $this->belongsTo(Ambiente::class, 'id_ambiente');
    }

    public function scopeDelDocente(Builder $query, int $idDocente): Builder
    {
        return $query->whereHas(
            'inscripcion',
            fn (Builder $inscripcion): Builder => $inscripcion->whereHas(
                'configuracion',
                fn (Builder $configuracion): Builder => $configuracion->where('id_docente', $idDocente)
            )
        );
    }
}

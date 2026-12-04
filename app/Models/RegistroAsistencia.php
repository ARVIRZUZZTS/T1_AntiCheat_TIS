<?php

/**
 * @file    RegistroAsistencia.php
 *
 * @author  Diego Tejerina <josediegotejerinamolina@gmail.com>
 *
 * @updated 2026-09-28
 *
 * Registro del ingreso de un estudiante a un examen y del usuario que lo registró.
 *
 * @changelog
 * - [T1, OchoaCesar] Modelo inicial y relación con el registrador.
 * - [Diego Tejerina] Propiedades y relación con central de riesgos.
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

<?php

/**
 * @file    EstudianteExamen.php
 *
 * @author  Diego Tejerina <josediegotejerinamolina@gmail.com>
 *
 * @updated 2026-09-28
 *
 * Inscripción de un estudiante con su estado de habilitación y último cambio.
 *
 * @changelog
 * - [T1, OchoaCesar] Modelo inicial y registro del último cambio.
 * - [Diego Tejerina] Estado como enum y anotaciones de propiedades.
 */

namespace App\Models;

use App\Enums\EstadoEstudianteExamen;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id_estudiante_examen
 * @property string $sis_estudiante
 * @property int $id_examen
 * @property EstadoEstudianteExamen $estado
 * @property ?string $motivo
 * @property ?int $modificado_por
 * @property ?Carbon $fecha_modificacion
 * @property ?int $id_configuracion_examen
 * @property ?int $id_curso
 */
class EstudianteExamen extends Model
{
    protected $table = 'estudiante_examen';

    protected $primaryKey = 'id_estudiante_examen';

    public $timestamps = false;

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'id_estudiante_examen',
        'sis_estudiante',
        'id_examen',
        'estado',
        'motivo',
        'modificado_por',
        'fecha_modificacion',
        'id_configuracion_examen',
        'id_curso',
    ];

    protected function casts(): array
    {
        return [
            'estado' => EstadoEstudianteExamen::class,
            'fecha_modificacion' => 'datetime',
        ];
    }

    /** @return BelongsTo<Estudiante, $this> */
    public function estudiante(): BelongsTo
    {
        return $this->belongsTo(Estudiante::class, 'sis_estudiante');
    }

    /** @return BelongsTo<Examen, $this> */
    public function examen(): BelongsTo
    {
        return $this->belongsTo(Examen::class, 'id_examen');
    }

    /** @return BelongsTo<Usuario, $this> */
    public function modificadoPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'modificado_por', 'id_usuario');
    }

    public function configuracion(): BelongsTo
    {
        return $this->belongsTo(ConfiguracionExamenDocente::class, 'id_configuracion_examen');
    }

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class, 'id_curso', 'id_curso');
    }

    public function scopeDelDocente(Builder $query, int $idDocente): Builder
    {
        return $query->whereHas(
            'configuracion',
            fn (Builder $configuracion): Builder => $configuracion->where('id_docente', $idDocente)
        );
    }

    public function scopeDelCurso(Builder $query, int $idCurso): Builder
    {
        return $query->where($this->qualifyColumn('id_curso'), $idCurso);
    }
}

<?php

/**
 * @file    Materia.php
 *
 * @author  Diego Tejerina <josediegotejerinamolina@gmail.com>
 *
 * Catálogo de materias con nombre normalizado para evitar duplicados.
 *
 * @changelog
 * - [Diego Tejerina] Modelo del catálogo de materias.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id_materia
 * @property ?string $codigo
 * @property string $nombre
 * @property string $nombre_normalizado
 * @property ?int $semestre
 * @property string $origen
 * @property ?string $fecha_creacion
 * @property ?int $creado_por
 */
class Materia extends Model
{
    public const ORIGEN_CATALOGO = 'catalogo';

    public const ORIGEN_USUARIO = 'agregada por usuario';

    protected $table = 'materia';

    protected $primaryKey = 'id_materia';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'codigo',
        'nombre',
        'nombre_normalizado',
        'semestre',
        'origen',
        'fecha_creacion',
        'creado_por',
    ];

    /** @return HasMany<Curso, $this> */
    public function cursos(): HasMany
    {
        return $this->hasMany(Curso::class, 'id_materia', 'id_materia');
    }

    /** Materias que son prerrequisito de esta. @return BelongsToMany<Materia, $this> */
    public function prerrequisitos(): BelongsToMany
    {
        return $this->belongsToMany(
            self::class,
            'materia_prerrequisito',
            'id_materia',
            'id_prerrequisito',
        );
    }

    /** @return BelongsTo<Usuario, $this> */
    public function creador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'creado_por', 'id_usuario');
    }
}

<?php

/**
 * @file    MaterialPersonalizado.php
 *
 * @author  Alex Candia <alex.leonar.candia@gmail.com>
 *
 * Material escrito para un examen; su número indica el orden dentro del examen.
 *
 * @changelog
 * - [Alex Candia] Modelo de materiales personalizados.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id_examen
 * @property int $numero_material
 * @property string $descripcion_material
 */
class MaterialPersonalizado extends Model
{
    protected $table = 'material_personalizado';

    protected $primaryKey = null;

    public $timestamps = false;

    public $incrementing = false;

    protected $fillable = [
        'id_examen',
        'numero_material',
        'descripcion_material',
    ];

    /** @return BelongsTo<Examen, $this> */
    public function examen(): BelongsTo
    {
        return $this->belongsTo(Examen::class, 'id_examen');
    }
}

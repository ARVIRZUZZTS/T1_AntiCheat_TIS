<?php

/**
 * @file    Material.php
 *
 * @author  Alex Candia <alex.leonar.candia@gmail.com>
 *
 * Modelo del catálogo de materiales permitidos en exámenes.
 *
 * @changelog
 * - [Alex Candia] Modelo inicial del catálogo.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id_material
 * @property string $descripcion
 */
class Material extends Model
{
    protected $table = 'material';

    protected $primaryKey = 'id_material';

    public $timestamps = false;

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'id_material',
        'descripcion',
    ];
}

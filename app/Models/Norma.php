<?php

/**
 * @file    Norma.php
 *
 * @author  Alex Candia <alex.leonar.candia@gmail.com>
 *
 * Modelo del catálogo de normas de examen.
 *
 * @changelog
 * - [Alex Candia] Modelo inicial del catálogo.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id_norma
 * @property string $detalle_norma
 */
class Norma extends Model
{
    protected $table = 'norma';

    protected $primaryKey = 'id_norma';

    public $timestamps = false;

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'id_norma',
        'detalle_norma',
    ];
}

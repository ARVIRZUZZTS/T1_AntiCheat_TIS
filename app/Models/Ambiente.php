<?php

/**
 * @file    Ambiente.php
 *
 * @author  Alex Candia <alex.leonar.candia@gmail.com>
 *
 * Modelo del catálogo de aulas y laboratorios para exámenes.
 *
 * @changelog
 * - [Alex Candia] Modelo inicial del catálogo.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id_ambiente
 * @property string $nombre_ambiente
 */
class Ambiente extends Model
{
    protected $table = 'ambiente';

    protected $primaryKey = 'id_ambiente';

    public $timestamps = false;

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'id_ambiente',
        'nombre_ambiente',
    ];
}

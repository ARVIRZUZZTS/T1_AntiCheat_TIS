<?php

/**
 * @file    TipoExamen.php
 *
 * @author  Alex Candia <alex.leonar.candia@gmail.com>
 *
 * Modelo del catálogo de tipos de examen; distinto del enum de dominio homónimo.
 *
 * @changelog
 * - [Alex Candia] Modelo del catálogo.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id_tipo_examen
 * @property string $nombre_tipo_examen
 */
class TipoExamen extends Model
{
    protected $table = 'tipo_examen';

    protected $primaryKey = 'id_tipo_examen';

    public $timestamps = false;

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'id_tipo_examen',
        'nombre_tipo_examen',
    ];
}

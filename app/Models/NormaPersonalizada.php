<?php

/**
 * @file    NormaPersonalizada.php
 *
 * @author  Alex Candia <alex.leonar.candia@gmail.com>
 *
 * Norma escrita para un examen; su número indica el orden dentro del examen.
 *
 * @changelog
 * - [Alex Candia] Modelo de normas personalizadas.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id_examen
 * @property int $numero_norma
 * @property string $descripcion_norma
 */
class NormaPersonalizada extends Model
{
    protected $table = 'norma_personalizada';

    protected $primaryKey = null;

    public $timestamps = false;

    public $incrementing = false;

    protected $fillable = [
        'id_examen',
        'numero_norma',
        'descripcion_norma',
    ];

    /** @return BelongsTo<Examen, $this> */
    public function examen(): BelongsTo
    {
        return $this->belongsTo(Examen::class, 'id_examen');
    }
}

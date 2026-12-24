<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CentralRiesgoEvidencia extends Model
{
    protected $table = 'central_riesgo_evidencia';

    protected $primaryKey = 'id_registro';

    public $timestamps = false;

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'id_registro',
        'contenido',
        'mime_type',
        'nombre_archivo',
        'created_at',
    ];

    /** @return BelongsTo<CentralRiesgo, $this> */
    public function incidencia(): BelongsTo
    {
        return $this->belongsTo(CentralRiesgo::class, 'id_registro', 'id_registro');
    }
}

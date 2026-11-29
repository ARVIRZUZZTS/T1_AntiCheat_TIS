<?php

namespace App\Models;

use App\Enums\EstadoCodigoVerificacion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CodigoVerificacion extends Model
{
    protected $table = 'codigo_verificacion';

    protected $primaryKey = 'id_codigo';

    public $timestamps = false;

    protected $fillable = [
        'id_usuario',
        'codigo_hash',
        'fecha_emision',
        'fecha_vencimiento',
        'estado',
        'intentos_fallidos',
    ];

    protected $casts = [
        'estado' => EstadoCodigoVerificacion::class,
        'fecha_emision' => 'datetime',
        'fecha_vencimiento' => 'datetime',
        'intentos_fallidos' => 'integer',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }
}

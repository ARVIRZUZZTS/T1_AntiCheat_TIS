<?php

/**
 * @file    Bitacora.php
 *
 * @author  T1 - Tech One SRL
 *
 * @created 2026-11-30
 *
 * @description
 * Modelo de la tabla `bitacora`: una fila por acción importante registrada
 * (inicio de sesión, alta/edición/baja de usuarios, cambios de rol, backups,
 * etc.). Solo lectura desde la interfaz del administrador; las filas las crean
 * los Services vía `RegistrarBitacoraService`.
 *
 * @changelog
 * - 2026-11-30  [T1]  feat: creación inicial del modelo.
 *
 * @see  App\Services\Bitacora\RegistrarBitacoraService
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id_bitacora
 * @property ?int $id_usuario
 * @property ?string $actor_nombre
 * @property string $accion
 * @property ?string $entidad
 * @property ?string $entidad_id
 * @property ?string $descripcion
 * @property ?string $ip
 * @property string $fecha
 */
class Bitacora extends Model
{
    protected $table = 'bitacora';

    protected $primaryKey = 'id_bitacora';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'fecha' => 'datetime',
    ];

    /** @return BelongsTo<Usuario, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }
}

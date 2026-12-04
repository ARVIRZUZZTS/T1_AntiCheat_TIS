<?php

/**
 * @file    Bitacora.php
 *
 * @author  T1 - Tech One SRL
 *
 * Modelo de acciones registradas en la bitácora administrativa.
 * Las fechas se muestran en la zona horaria de Bolivia.
 *
 * @changelog
 * - [T1] Modelo y conversión de fecha local.
 */

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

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
    /** Zona horaria en la que se muestran las fechas (Bolivia). */
    public const ZONA_LOCAL = 'America/La_Paz';

    protected $table = 'bitacora';

    protected $primaryKey = 'id_bitacora';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'fecha' => 'datetime',
    ];

    /**
     * Fecha para mostrar, convertida a la hora local de Bolivia. El valor
     * guardado es UTC (lo escribe RegistrarBitacoraService): se interpreta
     * explícitamente como UTC —sin depender de `app.timezone`— y se pasa a
     * `America/La_Paz`, así la pantalla siempre muestra la hora local correcta.
     *
     * @return Attribute<?CarbonInterface, never>
     */
    protected function fechaLocal(): Attribute
    {
        return Attribute::make(
            get: function (): ?CarbonInterface {
                $cruda = $this->getRawOriginal('fecha');

                if ($cruda === null || $cruda === '') {
                    return null;
                }

                return Carbon::parse($cruda, 'UTC')->setTimezone(self::ZONA_LOCAL);
            },
        )->shouldCache();
    }

    /** @return BelongsTo<Usuario, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }
}

<?php

/**
 * @file    NotificacionDocente.php
 *
 * @author  T1 - Tech One SRL
 *
 * Avisos para docentes y auxiliares sobre incidencias, exámenes y otros eventos.
 * El identificador se calcula en la aplicación; ocultar un aviso no modifica el caso.
 *
 * @changelog
 * - [T1] Modelo, fecha de eventos y detalles de cambios de examen.
 * - [David E. Chavez T.] Tipos de aviso de central de riesgo.
 * - [Alisson D. Alvarado] Registro de lectura del aviso.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id_notificacion
 * @property ?int $id_central_riesgo
 * @property ?int $id_curso
 * @property ?int $id_docente_destinatario
 * @property ?int $id_invitacion
 * @property string $tipo
 * @property string $estado
 * @property bool $oculta
 * @property ?Carbon $fecha_evento
 * @property ?Carbon $fecha_lectura
 * @property ?array<string, mixed> $detalles
 */
class NotificacionDocente extends Model
{
    protected $table = 'notificacion_docente';

    protected $primaryKey = 'id_notificacion';

    public $timestamps = false;

    public $incrementing = false;

    protected $keyType = 'int';

    /** @var list<string> */
    protected $fillable = [
        'id_notificacion',
        'id_central_riesgo',
        'id_curso',
        'id_docente_destinatario',
        'id_invitacion',
        'tipo',
        'estado',
        'oculta',
        'fecha_evento',
        'fecha_lectura',
        'detalles',
    ];

    protected function casts(): array
    {
        return [
            'oculta' => 'boolean',
            'fecha_evento' => 'datetime',
            'fecha_lectura' => 'datetime',
            'detalles' => 'array',
        ];
    }

    /** @return BelongsTo<CentralRiesgo, $this> */
    public function centralRiesgo(): BelongsTo
    {
        return $this->belongsTo(CentralRiesgo::class, 'id_central_riesgo', 'id_registro');
    }

    /** @return BelongsTo<Curso, $this> */
    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class, 'id_curso', 'id_curso');
    }

    /** @return BelongsTo<Usuario, $this> */
    public function destinatario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_docente_destinatario', 'id_usuario');
    }

    /** @return BelongsTo<InvitacionExamenCompartido, $this> */
    public function invitacion(): BelongsTo
    {
        return $this->belongsTo(InvitacionExamenCompartido::class, 'id_invitacion', 'id_invitacion');
    }
}

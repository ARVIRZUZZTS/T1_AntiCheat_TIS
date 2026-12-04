<?php

/**
 * @file    NotificacionDocentePolicy.php
 *
 * @author  T1 - Tech One SRL
 *
 * Autoriza al docente destinatario a ocultar sus notificaciones (HU 12).
 *
 * @changelog
 * - [T1] Autorización de ocultado por dueño.
 */

namespace App\Policies;

use App\Models\NotificacionDocente;
use App\Models\Rol;
use App\Models\Usuario;

class NotificacionDocentePolicy
{
    public function ocultar(Usuario $usuario, NotificacionDocente $notificacion): bool
    {
        if (! $usuario->roles()->where('nombre_rol', Rol::NOMBRE_DOCENTE)->exists()) {
            return false;
        }

        if ($notificacion->id_docente_destinatario !== null) {
            return (int) $notificacion->id_docente_destinatario === (int) $usuario->id_usuario;
        }

        return (int) $notificacion->curso?->sis_doc === (int) $usuario->id_usuario;
    }
}

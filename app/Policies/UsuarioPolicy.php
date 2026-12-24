<?php

/**
 * @file    UsuarioPolicy.php
 *
 * @author  Diego Tejerina <josediegotejerinamolina@gmail.com>
 *
 * Autoriza la gestión de usuarios y la eliminación de auxiliares.
 * Impide actuar sobre la propia cuenta o sobre el administrador protegido.
 *
 * @changelog
 * - [Diego Tejerina] Autorización para eliminar auxiliares.
 * - [Valery D. Ortuno P] Restricción al docente responsable.
 * - [T1] Gestión administrativa y protección del administrador.
 */

namespace App\Policies;

use App\Models\Usuario;

class UsuarioPolicy
{
    /** Solo un administrador entra a la gestión de usuarios del panel admin. */
    public function gestionar(Usuario $actor): bool
    {
        return $actor->esAdministrador();
    }

    /**
     * El administrador puede eliminar (lógicamente) a un docente o auxiliar.
     * Nunca al usuario protegido ni a sí mismo.
     */
    public function administrarEliminar(Usuario $actor, Usuario $objetivo): bool
    {
        return $this->administrarSobre($actor, $objetivo);
    }

    /**
     * El administrador puede deshabilitar o habilitar a un docente o auxiliar.
     * Nunca al usuario protegido ni a sí mismo.
     */
    public function administrarEstado(Usuario $actor, Usuario $objetivo): bool
    {
        return $this->administrarSobre($actor, $objetivo);
    }

    /**
     * Regla común de las acciones del administrador sobre otra cuenta: el actor
     * es administrador, el objetivo no es el protegido y no es él mismo.
     */
    private function administrarSobre(Usuario $actor, Usuario $objetivo): bool
    {
        if (! $actor->esAdministrador()) {
            return false;
        }

        if ($objetivo->estaProtegido()) {
            return false;
        }

        return (int) $actor->id_usuario !== (int) $objetivo->id_usuario;
    }

    /**
     * Indica si $actor puede eliminar (lógicamente) la cuenta $auxiliar.
     *
     * @param  Usuario  $actor  Usuario autenticado que intenta eliminar.
     * @param  Usuario  $auxiliar  Cuenta de auxiliar que se quiere eliminar.
     * @return bool Si la eliminación está permitida.
     *
     * @author Diego Tejerina <josediegotejerinamolina@gmail.com>
     *
     * @since  2026-11-27
     */
    public function eliminar(Usuario $actor, Usuario $auxiliar): bool
    {
        if ((int) $actor->id_usuario === (int) $auxiliar->id_usuario) {
            return false;
        }

        if (! $auxiliar->esAuxiliar()) {
            return false;
        }

        // Solo el docente responsable; el auxiliar coordinador no elimina.
        return $actor->esDocente()
            && $auxiliar->id_docente_responsable !== null
            && (int) $auxiliar->id_docente_responsable === (int) $actor->id_usuario;
    }
}

<?php

/**
 * @file    UsuarioPolicy.php
 *
 * @author  Diego Tejerina <josediegotejerinamolina@gmail.com>
 *
 * @created 2026-11-27
 *
 * @description
 * Autoriza acciones sobre una cuenta de usuario. Por ahora solo la eliminación
 * lógica de un auxiliar (subsección "Eliminar auxiliar"):
 *
 *  - El objetivo debe ser un auxiliar.
 *  - Nadie puede eliminarse a sí mismo.
 *  - El **docente responsable** (`id_docente_responsable`) puede eliminar a sus
 *    auxiliares.
 *  - El auxiliar coordinador no elimina: solo crea y asigna auxiliares.
 *
 * Laravel descubre la policy por convención de nombre (modelo `Usuario` →
 * `UsuarioPolicy`), igual que `CursoPolicy` y `ExamenPolicy`.
 *
 * El administrador gestiona a todos los usuarios (docentes y auxiliares), con
 * tres protecciones que valen también contra otro administrador:
 *
 *  - Nadie puede actuar sobre el usuario administrador **protegido**
 *    (`es_protegido`): no se lo elimina, deshabilita ni se le quita el rol.
 *  - Nadie puede eliminarse ni deshabilitarse a sí mismo.
 *  - Solo un administrador entra a la gestión de usuarios.
 *
 * @changelog
 * - 2026-11-27  [Diego Tejerina]  feat: creación inicial con eliminar().
 * - 2026-11-28  [Valery D. Ortuno P]  fix: solo el docente responsable
 *   elimina; el auxiliar coordinador ya no puede eliminar.
 * - 2026-11-30  [T1]  feat: gestión de usuarios del administrador y protección
 *   del administrador protegido (eliminar/deshabilitar/quitar rol).
 *
 * @see  App\Services\Auxiliar\EliminarAuxiliarService
 * @see  App\Services\Usuario\GestionarUsuarioService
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

<?php

/**
 * @file    RegistrarBitacoraService.php
 *
 * @author  T1 - Tech One SRL
 *
 * Registra acciones en la bitácora sin guardar contraseñas ni hashes.
 * Conserva el nombre del actor y guarda la fecha en UTC.
 *
 * @changelog
 * - [T1] Registro de acciones y normalización de fechas.
 */

namespace App\Services\Bitacora;

use App\Models\Bitacora;
use App\Models\Usuario;

class RegistrarBitacoraService
{
    // Acciones conocidas (valor de la columna `accion`).
    public const INICIO_SESION = 'inicio_sesion';

    public const USUARIO_CREADO = 'usuario_creado';

    public const USUARIO_EDITADO = 'usuario_editado';

    public const USUARIO_HABILITADO = 'usuario_habilitado';

    public const USUARIO_DESHABILITADO = 'usuario_deshabilitado';

    public const USUARIO_ELIMINADO = 'usuario_eliminado';

    public const CONTRASENA_RESTABLECIDA = 'contrasena_restablecida';

    public const ROL_CAMBIADO = 'rol_cambiado';

    public const BACKUP_CREADO = 'backup_creado';

    public const BACKUP_DESCARGADO = 'backup_descargado';

    public const CURSO_ELIMINADO = 'curso_eliminado';

    public const EXAMEN_ELIMINADO = 'examen_eliminado';

    public const ESTUDIANTE_CENTRAL_RIESGO = 'estudiante_central_riesgo';

    public const INCIDENCIA_CONFIRMADA = 'incidencia_confirmada';

    /**
     * Acciones conocidas del sistema. Se usan para poblar el filtro de la
     * bitácora, de modo que el selector las muestre aunque todavía no exista
     * ningún registro de ese tipo.
     *
     * @var list<string>
     */
    public const ACCIONES = [
        self::INICIO_SESION,
        self::USUARIO_CREADO,
        self::USUARIO_EDITADO,
        self::USUARIO_HABILITADO,
        self::USUARIO_DESHABILITADO,
        self::USUARIO_ELIMINADO,
        self::CONTRASENA_RESTABLECIDA,
        self::BACKUP_CREADO,
        self::BACKUP_DESCARGADO,
        self::CURSO_ELIMINADO,
        self::EXAMEN_ELIMINADO,
        self::ESTUDIANTE_CENTRAL_RIESGO,
        self::INCIDENCIA_CONFIRMADA,
    ];

    /**
     * Registra una acción. El registro de auditoría nunca debe romper la acción
     * principal: si la escritura falla (por ejemplo, la tabla no existe en una
     * conexión de prueba), se reporta y se devuelve null en vez de propagar.
     *
     * @param  string  $accion  Una de las constantes de esta clase (u otra).
     * @param  Usuario|null  $actor  Quién la hizo; null para acciones del sistema.
     * @param  string|null  $entidad  Tipo de cosa afectada ('usuario', 'backup', ...).
     * @param  string|int|null  $entidadId  Id o nombre de la cosa afectada.
     * @param  string|null  $descripcion  Texto breve y legible de la acción.
     */
    public function registrar(
        string $accion,
        ?Usuario $actor = null,
        ?string $entidad = null,
        string|int|null $entidadId = null,
        ?string $descripcion = null,
    ): ?Bitacora {
        try {
            return Bitacora::create([
                'id_usuario' => $actor?->id_usuario,
                'actor_nombre' => $actor !== null ? $this->nombreActor($actor) : null,
                'accion' => $accion,
                'entidad' => $entidad,
                'entidad_id' => $entidadId !== null ? (string) $entidadId : null,
                'descripcion' => $descripcion,
                'ip' => $this->ip(),
                // Se guarda el instante en UTC a propósito: la columna es
                // `timestamp without time zone`, así que normalizar a UTC evita
                // que filas escritas con distinta zona horaria de la app queden
                // desfasadas entre sí. La pantalla lo convierte a hora local.
                'fecha' => now()->utc(),
            ]);
        } catch (\Throwable $error) {
            report($error);

            return null;
        }
    }

    /** Nombre legible del actor: nombre de usuario o, si falta, el cod_sis. */
    private function nombreActor(Usuario $actor): string
    {
        $nombre = trim(((string) $actor->nombre_usuario).' '.((string) $actor->apellido));

        return $nombre !== '' ? $nombre : (string) $actor->cod_sis;
    }

    /** IP de la petición actual, si la hay (en consola/tests puede no haber). */
    private function ip(): ?string
    {
        try {
            return request()?->ip();
        } catch (\Throwable) {
            return null;
        }
    }
}

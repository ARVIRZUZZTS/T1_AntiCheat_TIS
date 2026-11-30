<?php

/**
 * @file    RegistrarBitacoraService.php
 *
 * @author  T1 - Tech One SRL
 *
 * @created 2026-11-30
 *
 * @description
 * Registra una acción en la bitácora (tabla `bitacora`). Es el único lugar que
 * escribe la bitácora; los demás Services lo invocan. Toma el actor (usuario
 * autenticado) y guarda una copia de su nombre para que el registro siga siendo
 * legible aunque el usuario cambie o se elimine. La IP se toma de la petición
 * actual cuando hay una.
 *
 * Nunca registra datos sensibles (contraseñas, hashes): solo el hecho, la
 * entidad afectada y una descripción breve.
 *
 * @changelog
 * - 2026-11-30  [T1]  feat: creación inicial del registro de bitácora.
 * - 2026-11-29  [T1]  feat: acciones "estudiante a central de riesgo" e
 *   "incidencia confirmada" y lista ACCIONES de acciones conocidas.
 * - 2026-11-30  [T1]  fix: la fecha se guarda siempre en UTC (now()->utc()),
 *   para que el instante quede consistente aunque la zona horaria de la app
 *   cambie entre despliegues; la pantalla la convierte a hora local.
 * - 2026-11-30  [T1]  chore: se quita rol_cambiado de ACCIONES (no hay ninguna
 *   accion del sistema que lo registre todavia).
 *
 * @see  App\Models\Bitacora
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

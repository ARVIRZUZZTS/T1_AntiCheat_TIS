<?php

/**
 * @file    EstadoCuenta.php
 *
 * @author  Valery D. Ortuno P <valerydariana98@gmail.com>
 *
 * Estados de cuenta y mensajes de acceso para usuarios.
 *
 * @changelog
 * - [Valery D. Ortuno P] Estados de validación de cuenta.
 * - [Diego Tejerina] Confirmación por correo y eliminación lógica.
 * - [T1] Deshabilitación administrativa.
 */

namespace App\Enums;

enum EstadoCuenta: string
{
    case Pendiente = 'pendiente';
    case PendienteCorreo = 'pendiente_correo';
    case Habilitada = 'habilitada';
    case Rechazada = 'rechazada';
    case Eliminada = 'eliminada';
    case Deshabilitada = 'deshabilitada';

    /**
     * Mensaje del login para una cuenta que no puede ingresar, o null si puede.
     *
     * @param  self|string|null  $estado  Estado de la cuenta (null: cuenta anterior a la columna).
     */
    public static function mensajeAcceso(self|string|null $estado): ?string
    {
        $estado = $estado instanceof self ? $estado : self::tryFrom((string) $estado);

        return match ($estado) {
            self::Pendiente => 'Tu cuenta aun esta en proceso de validacion. Podras ingresar cuando dos docentes la aprueben.',
            self::PendienteCorreo => 'Debes confirmar tu correo electrónico antes de iniciar sesión.',
            self::Rechazada => 'Tu solicitud de registro fue rechazada.',
            self::Eliminada => 'Tu cuenta fue eliminada.',
            self::Deshabilitada => 'Tu cuenta esta deshabilitada. Contacta al administrador.',
            default => null,
        };
    }
}

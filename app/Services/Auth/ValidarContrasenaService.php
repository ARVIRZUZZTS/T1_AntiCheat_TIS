<?php

namespace App\Services\Auth;

class ValidarContrasenaService
{
    public const MENSAJE_CONTRASENA_REQUERIDA = 'La contraseña es requerida';

    public const MENSAJE_CONTRASENA_CORTA = 'La contraseña debe tener al menos 8 caracteres';

    public const MENSAJE_CONFIRMACION_REQUERIDA = 'La confirmación de contraseña es requerida';

    public const MENSAJE_CONTRASENAS_DISTINTAS = 'Las contraseñas no coinciden';

    public function errores(string $contrasena, string $confirmacion): array
    {
        $contrasena = trim($contrasena);
        $confirmacion = trim($confirmacion);
        $errores = [];

        if ($contrasena === '') {
            $errores['contrasena'] = self::MENSAJE_CONTRASENA_REQUERIDA;
        } elseif (mb_strlen($contrasena) < 8) {
            $errores['contrasena'] = self::MENSAJE_CONTRASENA_CORTA;
        }

        if ($confirmacion === '') {
            $errores['confirmarContrasena'] = self::MENSAJE_CONFIRMACION_REQUERIDA;
        } elseif ($contrasena !== '' && $contrasena !== $confirmacion) {
            $errores['confirmarContrasena'] = self::MENSAJE_CONTRASENAS_DISTINTAS;
        }

        return $errores;
    }
}

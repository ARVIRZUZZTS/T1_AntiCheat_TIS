<?php

namespace App\Services\Auth;

use App\Models\Usuario;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class CambiarContrasenaService
{
    public const MENSAJE_ACTUAL_INCORRECTA = 'La contraseña actual no es correcta';

    public const MENSAJE_NUEVA_IGUAL = 'La contraseña nueva debe ser diferente de la actual';

    public const MENSAJE_EXITO = 'Contraseña actualizada correctamente.';

    public function __construct(
        private readonly ValidarContrasenaService $validadorContrasena,
    ) {
    }

    public function cambiar(Usuario $usuario, string $actual, string $nueva, string $confirmacion): void
    {
        $actual = trim($actual);
        $nueva = trim($nueva);
        $errores = $this->validadorContrasena->errores($nueva, $confirmacion);

        if (! Hash::check($actual, (string) $usuario->password)) {
            $errores['contrasenaActual'] = self::MENSAJE_ACTUAL_INCORRECTA;
        } elseif (Hash::check($nueva, (string) $usuario->password)) {
            $errores['contrasena'] = self::MENSAJE_NUEVA_IGUAL;
        }

        if ($errores !== []) {
            throw ValidationException::withMessages($errores);
        }

        $usuario->password = Hash::make($nueva);
        $usuario->save();
    }
}

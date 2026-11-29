<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use App\Services\Auth\CambiarContrasenaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CambiarContrasenaController extends Controller
{
    public function __construct(
        private readonly CambiarContrasenaService $cambiarContrasena,
    ) {
    }

    public function cambiar(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'contrasenaActual' => ['required', 'string'],
            'contrasena' => ['required', 'string'],
            'confirmarContrasena' => ['required', 'string'],
        ], [
            'contrasenaActual.required' => 'La contraseña actual es obligatoria',
            'contrasena.required' => 'La contraseña nueva es obligatoria',
            'confirmarContrasena.required' => 'La confirmación de contraseña es obligatoria',
        ]);

        $usuario = $request->user('web');
        abort_unless($usuario instanceof Usuario, 401);

        try {
            $this->cambiarContrasena->cambiar(
                $usuario,
                (string) $datos['contrasenaActual'],
                (string) $datos['contrasena'],
                (string) $datos['confirmarContrasena']
            );
        } catch (ValidationException $error) {
            return response()->json(['errors' => $error->errors()], 422);
        }

        return response()->json(['mensaje' => CambiarContrasenaService::MENSAJE_EXITO]);
    }
}

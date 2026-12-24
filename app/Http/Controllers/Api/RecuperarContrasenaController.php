<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\CodigoVerificacionException;
use App\Http\Controllers\Controller;
use App\Mail\CodigoRecuperacionContrasenaMail;
use App\Models\Usuario;
use App\Services\Auth\CodigoVerificacionService;
use App\Services\Auth\ValidarContrasenaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Throwable;

class RecuperarContrasenaController extends Controller
{
    public const MENSAJE_GENERAL = 'Si el correo existe, te enviamos un código de verificación. Revisa tu bandeja de entrada.';

    public const MENSAJE_EXITO = 'Contraseña restablecida correctamente. Ya puedes iniciar sesión.';

    public function __construct(
        private readonly CodigoVerificacionService $codigos,
        private readonly ValidarContrasenaService $validadorContrasena,
    ) {
    }

    public function solicitar(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'correo' => ['required', 'email', 'max:254'],
        ], [
            'correo.required' => 'El correo electrónico es obligatorio',
            'correo.email' => 'El correo electrónico no es válido',
        ]);

        $correo = mb_strtolower(trim((string) $datos['correo']));
        $usuario = $this->buscarPorCorreo($correo);

        if ($usuario !== null) {
            try {
                $codigo = $this->codigos->emitir($usuario);

                if ($this->debeEnviarCorreo()) {
                    Mail::to((string) $usuario->correo)->send(
                        new CodigoRecuperacionContrasenaMail($usuario, $codigo)
                    );
                } elseif (app()->environment('local') && app()->runningInConsole()) {
                    fwrite(STDOUT, "\nCodigo de recuperacion: ".$codigo."\n");
                }
            } catch (CodigoVerificacionException) {
            } catch (Throwable $error) {
                report($error);
            }
        }

        return response()->json(['mensaje' => self::MENSAJE_GENERAL]);
    }

    public function restablecer(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'correo' => ['required', 'email', 'max:254'],
            'codigo' => ['required', 'string', 'size:8', 'regex:/^\d{8}$/'],
            'contrasena' => ['required', 'string'],
            'confirmarContrasena' => ['required', 'string'],
        ], [
            'correo.required' => 'El correo electrónico es obligatorio',
            'correo.email' => 'El correo electrónico no es válido',
            'codigo.required' => 'El código es obligatorio',
            'codigo.size' => 'El código debe tener 8 dígitos',
            'codigo.regex' => 'El código debe tener 8 dígitos',
        ]);

        $errores = $this->validadorContrasena->errores(
            (string) $datos['contrasena'],
            (string) $datos['confirmarContrasena']
        );

        if ($errores !== []) {
            return response()->json(['errors' => $errores], 422);
        }

        $correo = mb_strtolower(trim((string) $datos['correo']));
        $usuario = $this->buscarPorCorreo($correo);

        if ($usuario === null) {
            return response()->json([
                'errors' => ['codigo' => CodigoVerificacionService::MENSAJE_CODIGO_INCORRECTO],
            ], 422);
        }

        try {
            $this->codigos->validar($usuario, (string) $datos['codigo']);
        } catch (CodigoVerificacionException $error) {
            return response()->json([
                'errors' => ['codigo' => $error->getMessage()],
            ], 422);
        }

        $usuario->password = Hash::make(trim((string) $datos['contrasena']));
        $usuario->save();

        return response()->json(['mensaje' => self::MENSAJE_EXITO]);
    }

    private function debeEnviarCorreo(): bool
    {
        return (string) config('mail.default') !== 'log';
    }

    private function buscarPorCorreo(string $correo): ?Usuario
    {
        return Usuario::query()
            ->whereRaw('lower(btrim(correo)) = ?', [$correo])
            ->first();
    }
}

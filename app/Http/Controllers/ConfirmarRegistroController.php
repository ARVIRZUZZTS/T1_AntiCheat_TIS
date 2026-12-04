<?php

/**
 * @file    ConfirmarRegistroController.php
 *
 * @author  Diego Tejerina <josediegotejerinamolina@gmail.com>
 *
 * Confirma el registro docente mediante enlace firmado (HU 27).
 * La firma se valida aquí para mostrar errores de enlace en el login.
 *
 * @changelog
 * - [Diego Tejerina] Confirmación de correo institucional.
 */

namespace App\Http\Controllers;

use App\Enums\EstadoCuenta;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ConfirmarRegistroController extends Controller
{
    public const MENSAJE_EXITO = 'Tu cuenta fue confirmada. Ya puedes iniciar sesión.';

    public const MENSAJE_YA_CONFIRMADA = 'Tu cuenta ya estaba confirmada. Puedes iniciar sesión.';

    public const MENSAJE_ENLACE_INVALIDO = 'El enlace de confirmación no es válido o ya expiró. Vuelve a registrarte para recibir uno nuevo.';

    /**
     * Habilita la cuenta si el enlace firmado es válido.
     *
     * @param  Request  $request  Petición con la firma del enlace.
     * @param  Usuario  $usuario  Docente a confirmar (route model binding).
     *
     * @return RedirectResponse  Siempre al login, con el aviso correspondiente.
     */
    public function __invoke(Request $request, Usuario $usuario): RedirectResponse
    {
        if (! $request->hasValidSignature()) {
            return redirect()->route('login')->withErrors(['registro' => self::MENSAJE_ENLACE_INVALIDO]);
        }

        if ($usuario->estado_cuenta === EstadoCuenta::Habilitada->value) {
            return redirect()->route('login')->with('status', self::MENSAJE_YA_CONFIRMADA);
        }

        if ($usuario->estado_cuenta !== EstadoCuenta::PendienteCorreo->value) {
            // Una cuenta externa (validación manual) o rechazada no se habilita
            // por este enlace: el enlace solo lo reciben los correos verificables.
            return redirect()->route('login')->withErrors(['registro' => self::MENSAJE_ENLACE_INVALIDO]);
        }

        $usuario->estado_cuenta = EstadoCuenta::Habilitada->value;
        $usuario->save();

        return redirect()->route('login')->with('status', self::MENSAJE_EXITO);
    }
}

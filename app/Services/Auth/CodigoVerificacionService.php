<?php

namespace App\Services\Auth;

use App\Enums\EstadoCodigoVerificacion;
use App\Exceptions\CodigoVerificacionException;
use App\Models\CodigoVerificacion;
use App\Models\Usuario;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CodigoVerificacionService
{
    public const MENSAJE_CODIGO_INCORRECTO = 'El código no es correcto.';

    public const MENSAJE_CODIGO_VENCIDO = 'El código venció. Solicita uno nuevo.';

    public const MENSAJE_CODIGO_USADO = 'Ese código ya fue usado.';

    public const MENSAJE_CODIGO_INVALIDADO = 'Ese código ya no es válido. Solicita uno nuevo.';

    public const MENSAJE_DEMASIADOS_INTENTOS = 'Demasiados intentos fallidos. Solicita un código nuevo.';

    public const LONGITUD = 8;

    public function emitir(Usuario $usuario): string
    {
        return DB::transaction(function () use ($usuario): string {
            $ahora = Carbon::now();
            $espera = (int) config('codigos.reenvio_segundos');

            $ultimo = CodigoVerificacion::query()
                ->where('id_usuario', $usuario->getKey())
                ->latest('id_codigo')
                ->first();

            if (
                $ultimo !== null
                && $ahora->diffInSeconds(Carbon::parse((string) $ultimo->getAttribute('fecha_emision'))) < $espera
            ) {
                throw new CodigoVerificacionException(
                    'Debes esperar '.$espera.' segundos antes de pedir otro código.'
                );
            }

            CodigoVerificacion::query()
                ->where('id_usuario', $usuario->getKey())
                ->where('estado', EstadoCodigoVerificacion::Vigente)
                ->update(['estado' => EstadoCodigoVerificacion::Invalidado]);

            $codigo = $this->generarCodigo();
            $minutos = (int) config('codigos.minutos_validez');

            CodigoVerificacion::query()->create([
                'id_usuario' => $usuario->getKey(),
                'codigo_hash' => $this->hash($codigo, (int) $usuario->getKey()),
                'fecha_emision' => $ahora,
                'fecha_vencimiento' => $ahora->copy()->addMinutes($minutos),
                'estado' => EstadoCodigoVerificacion::Vigente,
                'intentos_fallidos' => 0,
            ]);

            return $codigo;
        });
    }

    public function validar(Usuario $usuario, string $codigo): void
    {
        DB::transaction(function () use ($usuario, $codigo): void {
            $registro = CodigoVerificacion::query()
                ->where('id_usuario', $usuario->getKey())
                ->latest('id_codigo')
                ->lockForUpdate()
                ->first();

            if (! $registro instanceof CodigoVerificacion) {
                throw new CodigoVerificacionException(self::MENSAJE_CODIGO_INCORRECTO);
            }

            $this->asegurarVigente($registro);

            $normalizado = preg_replace('/\D/', '', $codigo) ?? '';

            if (hash_equals($this->hash($normalizado, (int) $usuario->getKey()), (string) $registro->getAttribute('codigo_hash'))) {
                $registro->setAttribute('estado', EstadoCodigoVerificacion::Usado);
                $registro->save();

                return;
            }

            $intentos = (int) $registro->getAttribute('intentos_fallidos') + 1;
            $registro->setAttribute('intentos_fallidos', $intentos);

            if ($intentos >= (int) config('codigos.intentos_maximos')) {
                $registro->setAttribute('estado', EstadoCodigoVerificacion::Invalidado);
                $registro->save();
                throw new CodigoVerificacionException(self::MENSAJE_DEMASIADOS_INTENTOS);
            }

            $registro->save();
            throw new CodigoVerificacionException(self::MENSAJE_CODIGO_INCORRECTO);
        });
    }

    private function asegurarVigente(CodigoVerificacion $registro): void
    {
        $estado = $registro->getAttribute('estado');

        if ($estado === EstadoCodigoVerificacion::Usado) {
            throw new CodigoVerificacionException(self::MENSAJE_CODIGO_USADO);
        }

        if ($estado === EstadoCodigoVerificacion::Invalidado) {
            throw new CodigoVerificacionException(self::MENSAJE_CODIGO_INVALIDADO);
        }

        if ($estado === EstadoCodigoVerificacion::Caducado) {
            throw new CodigoVerificacionException(self::MENSAJE_CODIGO_VENCIDO);
        }

        $vencimiento = Carbon::parse((string) $registro->getAttribute('fecha_vencimiento'));

        if ($vencimiento->lessThanOrEqualTo(Carbon::now())) {
            $registro->setAttribute('estado', EstadoCodigoVerificacion::Caducado);
            $registro->save();
            throw new CodigoVerificacionException(self::MENSAJE_CODIGO_VENCIDO);
        }
    }

    private function generarCodigo(): string
    {
        $codigo = '';

        for ($i = 0; $i < self::LONGITUD; $i++) {
            $codigo .= (string) random_int(0, 9);
        }

        return $codigo;
    }

    private function hash(string $codigo, int $idUsuario): string
    {
        $secreto = (string) config('codigos.secreto');

        if ($secreto === '') {
            throw new RuntimeException('Falta configurar CODIGOS_SECRETO o APP_KEY.');
        }

        return hash_hmac('sha256', $codigo.'|'.$idUsuario.'|recuperacion', $secreto);
    }
}

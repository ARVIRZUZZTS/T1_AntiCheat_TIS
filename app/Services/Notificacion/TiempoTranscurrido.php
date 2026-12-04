<?php

/**
 * @file    TiempoTranscurrido.php
 *
 * @author  T1 - Tech One SRL
 *
 * Formatea tiempo transcurrido en español con una referencia de tiempo opcional.
 *
 * @changelog
 * - [T1] Formato de tiempo para notificaciones (HU 12).
 */

namespace App\Services\Notificacion;

use Carbon\CarbonInterface;

class TiempoTranscurrido
{
    /**
     * Texto legible del tiempo transcurrido entre una fecha y "ahora".
     *
     * @param  CarbonInterface  $fecha  Momento del que se mide el tiempo.
     * @param  ?CarbonInterface  $ahora  Referencia; por defecto, el momento actual.
     * @return string Texto en español, con la inicial en mayúscula.
     */
    public function enEspanol(CarbonInterface $fecha, ?CarbonInterface $ahora = null): string
    {
        $referencia = $ahora ?? now();

        $texto = $fecha
            ->locale('es')
            ->diffForHumans($referencia, [
                'parts' => 1,
                'syntax' => CarbonInterface::DIFF_RELATIVE_TO_NOW,
            ]);

        return ucfirst($texto);
    }
}

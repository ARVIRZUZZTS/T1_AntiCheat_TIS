<?php

/**
 * @file    ResultadoCreacionAuxiliar.php
 *
 * @author  Diego Tejerina <josediegotejerinamolina@gmail.com>
 *
 * Cuenta creada y resultado del envío de credenciales.
 *
 * @changelog
 * - [Diego Tejerina] Resultado del alta de auxiliar.
 */

namespace App\Support\DTO;

use App\Models\Usuario;

final readonly class ResultadoCreacionAuxiliar
{
    /**
     * @param  Usuario  $auxiliar              Auxiliar recién creado.
     * @param  bool     $credencialesEnviadas  true si el correo al auxiliar se envió.
     */
    public function __construct(
        public Usuario $auxiliar,
        public bool $credencialesEnviadas,
    ) {
    }
}

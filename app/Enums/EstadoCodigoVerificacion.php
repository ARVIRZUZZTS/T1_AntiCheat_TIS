<?php

namespace App\Enums;

enum EstadoCodigoVerificacion: string
{
    case Vigente = 'VIGENTE';
    case Usado = 'USADO';
    case Caducado = 'CADUCADO';
    case Invalidado = 'INVALIDADO';
}

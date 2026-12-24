<?php

return [

    'secreto' => env('CODIGOS_SECRETO', env('APP_KEY', '')),

    'minutos_validez' => max(1, (int) env('CODIGOS_MINUTOS_VALIDEZ', 10)),

    'intentos_maximos' => max(1, (int) env('CODIGOS_INTENTOS_MAXIMOS', 5)),

    'reenvio_segundos' => max(0, (int) env('CODIGOS_REENVIO_SEGUNDOS', 60)),

];

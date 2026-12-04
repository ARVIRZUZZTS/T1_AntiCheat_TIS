<?php

/**
 * @file    ListarGestionesService.php
 *
 * @author  Valery D. Ortuno P <valerydariana98@gmail.com>
 *
 * @updated 2026-10-26
 *
 * Catálogo cacheado de gestiones para formularios y validación de cursos.
 *
 * @changelog
 * - [Valery D. Ortuno P] Catálogo de gestiones y caché.
 */

namespace App\Services\Curso;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ListarGestionesService
{
    /** Minutos que se cachea el catálogo. */
    public const CACHE_MINUTOS = 10;

    /** Clave de caché del catálogo. */
    public const CACHE_CLAVE = 'catalogos.gestiones';

    /**
     * Gestiones ordenadas como en el calendario académico (por id).
     *
     * @return array<int, string>  id_tipo_gestion => etiqueta ("Primer semestre").
     *
     * @author Valery D. Ortuno P <valerydariana98@gmail.com>
     * @since  2026-10-24
     */
    public function ejecutar(): array
    {
        return Cache::remember(
            self::CACHE_CLAVE,
            now()->addMinutes(self::CACHE_MINUTOS),
            fn (): array => DB::table('tipo_gestion')
                ->orderBy('id_tipo_gestion')
                ->pluck('nombre_tipo_gestion', 'id_tipo_gestion')
                ->map(fn (string $nombre): string => Str::ucfirst($nombre))
                ->all(),
        );
    }
}

<?php

/**
 * @file    DetalleIncidenciaModalVistaTest.php
 *
 * @author  OchoaCesar <cesareduardonick@gmail.com>
 *
 * @created 2026-10-11
 *
 * @updated 2026-10-11
 * @updated 2026-12-23
 *
 * @description Pruebas de fuente de lo que usa el detalle de incidencias de la
 * central de riesgos: que las rutas de la API (detalle, confirmar, rechazar)
 * estén registradas y que el layout exponga el token CSRF para los POST.
 *
 * @changelog
 * - 2026-10-11  [OchoaCesar]  test: creación inicial (fuente, sin Supabase).
 * - 2026-12-23  [Valery D. Ortuno P]  test: se borró el componente
 *   `x-ui.modal-detalle-incidencia` (ya no lo usaba ninguna pantalla); quedan
 *   las pruebas de las rutas de la API y del token CSRF del layout.
 *
 * @see App\Http\Controllers\Api\DetalleIncidenciaController
 * @see App\Http\Controllers\Api\ResolverIncidenciaController
 */

namespace Tests\Feature\CentralRiesgo;

use Tests\TestCase;

class DetalleIncidenciaModalVistaTest extends TestCase
{
    /** @throws \Throwable Si alguno de los archivos no se puede leer. */
    private function fuente(string $ruta): string
    {
        $contenido = file_get_contents(resource_path($ruta));
        $this->assertIsString($contenido);

        return $contenido;
    }

    /** @throws \Throwable Si falta alguna de las tres rutas de la API. */
    public function test_las_rutas_de_la_api_estan_registradas(): void
    {
        $this->assertSame('/api/incidencias/__ID__', route('api.incidencias.detalle', ['idIncidencia' => '__ID__'], false));
        $this->assertSame('/api/incidencias/__ID__/evidencia', route('api.incidencias.evidencia', ['idIncidencia' => '__ID__'], false));
        $this->assertSame('/api/incidencias/__ID__/confirmar', route('api.incidencias.confirmar', ['idIncidencia' => '__ID__'], false));
        $this->assertSame('/api/incidencias/__ID__/rechazar', route('api.incidencias.rechazar', ['idIncidencia' => '__ID__'], false));
    }

    /** @throws \Throwable Si el layout no expone la meta con la que se lee el token. */
    public function test_el_layout_expone_el_token_csrf(): void
    {
        $layout = $this->fuente('views/layouts/app.blade.php');
        $this->assertStringContainsString('<meta name="csrf-token"', $layout);
        $this->assertStringContainsString('csrf_token()', $layout);
    }

    /** @throws \Throwable Si el modal no muestra el fallback cuando no hay evidencia. */
    public function test_el_modal_de_central_riesgos_muestra_el_fallback_sin_evidencia(): void
    {
        $this->assertStringContainsString(
            'Sin evidencia adjunta',
            $this->fuente('views/components/ui/modal-central-riesgos.blade.php'),
        );
    }
}

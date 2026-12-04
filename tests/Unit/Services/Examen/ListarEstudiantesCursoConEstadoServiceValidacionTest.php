<?php

/**
 * @file    ListarEstudiantesCursoConEstadoServiceValidacionTest.php
 *
 * @author  Diego Tejerina <josediegotejerinamolina@gmail.com>
 *
 * @updated 2026-09-26
 *
 * Pruebas de delegación de la búsqueda al servicio compartido.
 *
 * @changelog
 * - [T1] Pruebas iniciales de validación.
 * - [Alisson D. Alvarado] Cobertura de la delegación de búsqueda.
 */

namespace Tests\Unit\Services\Examen;

use App\Services\Examen\BusquedaEstudianteService;
use App\Services\Examen\ListarEstudiantesCursoConEstadoService;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

class ListarEstudiantesCursoConEstadoServiceValidacionTest extends TestCase
{
    private BusquedaEstudianteService $busqueda;

    private ListarEstudiantesCursoConEstadoService $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->busqueda = new BusquedaEstudianteService;
        $this->servicio = new ListarEstudiantesCursoConEstadoService($this->busqueda);
    }

    public function test_acepta_el_criterio_de_busqueda_por_inyeccion(): void
    {
        $this->assertInstanceOf(ListarEstudiantesCursoConEstadoService::class, $this->servicio);
    }

    public function test_el_servicio_usa_el_criterio_inyectado(): void
    {
        $propiedad = new ReflectionProperty(ListarEstudiantesCursoConEstadoService::class, 'busqueda');

        $this->assertSame($this->busqueda, $propiedad->getValue($this->servicio));
    }

    public function test_el_servicio_no_duplica_la_validacion_de_busqueda(): void
    {
        $this->assertFalse(method_exists($this->servicio, 'validarBusqueda'));
    }
}

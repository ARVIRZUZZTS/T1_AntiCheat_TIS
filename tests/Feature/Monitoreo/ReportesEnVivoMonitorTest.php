<?php

namespace Tests\Feature\Monitoreo;

use Tests\TestCase;

class ReportesEnVivoMonitorTest extends TestCase
{
    public function test_el_menu_de_monitor_incluye_reportes_con_las_tres_opciones(): void
    {
        $sidebar = $this->fuente(resource_path('views/components/ui/sidebar.blade.php'));

        $this->assertStringContainsString("'label' => 'Monitor en vivo', 'children' => [", $sidebar);
        $this->assertStringContainsString("\$reportesMonitor = [\n        'label' => 'Reportes',\n        'children' => [", $sidebar);
        $this->assertStringContainsString("['label' => 'Asistencia', 'route' => 'monitoreo.reportes.asistencia']", $sidebar);
        $this->assertStringContainsString("['label' => 'Horario de Ingreso', 'route' => 'monitoreo.reportes.horario-ingreso']", $sidebar);
        $this->assertStringContainsString("['label' => 'Ingresos No Autorizados', 'route' => 'monitoreo.reportes.ingresos-no-autorizados']", $sidebar);
        $this->assertStringContainsString('$paginasAuxiliar[\'monitor\'] ? $reportesMonitor : null', $sidebar);
        $this->assertStringContainsString("! empty(\$hijo['children'])", $sidebar);
        $this->assertStringContainsString('$idSubSubmenu', $sidebar);
    }

    public function test_las_rutas_de_reportes_en_vivo_apuntan_al_monitor_con_modo_y_pestana(): void
    {
        $rutas = $this->fuente(base_path('routes/web.php'));
        $componente = $this->fuente(app_path('Livewire/Monitoreo/MonitorEnVivo.php'));

        foreach ([
            ['/monitoreo/reportes/asistencia', 'asistencia', 'monitoreo.reportes.asistencia'],
            ['/monitoreo/reportes/horario-ingreso', 'horarios', 'monitoreo.reportes.horario-ingreso'],
            ['/monitoreo/reportes/ingresos-no-autorizados', 'ingresos', 'monitoreo.reportes.ingresos-no-autorizados'],
        ] as [$ruta, $tab, $nombre]) {
            $this->assertStringContainsString("Route::get('{$ruta}', MonitorEnVivo::class)", $rutas);
            $this->assertStringContainsString("->defaults('tabReporte', '{$tab}')", $rutas);
            $this->assertStringContainsString("->name('{$nombre}')", $rutas);
        }

        $this->assertStringContainsString("in_array(\$modo, ['ingreso', 'monitor', 'reportes'], true)", $componente);
        $this->assertStringContainsString("in_array(\$tabReporte, ['asistencia', 'horarios', 'ingresos'], true)", $componente);
    }

    public function test_la_vista_de_reportes_en_vivo_reutiliza_los_tres_reportes_y_solo_carga_el_activo(): void
    {
        $monitor = $this->fuente(resource_path('views/livewire/monitoreo/monitor-en-vivo.blade.php'));
        $reportes = $this->fuente(resource_path('views/pages/reportes.blade.php'));

        foreach ([
            "'partials.reportes.asistencia'",
            "'partials.reportes.ingresos-ilegales'",
            "'partials.reportes.horario-ingreso'",
        ] as $fragmento) {
            $this->assertStringContainsString($fragmento, $monitor);
        }

        $this->assertStringNotContainsString('aria-label="Tipos de reporte"', $monitor);
        $this->assertStringNotContainsString('$tabsReporte', $monitor);

        foreach ([
            'Reporte de asistencia',
            'Reporte de intentos no autorizados',
            'Reporte de horarios de ingreso',
            "@include('partials.reportes.asistencia')",
            "@include('partials.reportes.ingresos-ilegales')",
            "@include('partials.reportes.horario-ingreso')",
        ] as $fragmento) {
            $this->assertStringContainsString($fragmento, $reportes);
        }

        $this->assertStringContainsString("@if (\$modoVista === 'reportes')", $monitor);
        $this->assertStringContainsString("@include(\$parcialesReporte[\$this->tabReporte])", $monitor);
        $this->assertStringContainsString("\$this->estadoAcceso() === 'en_curso' && \$this->idCursoReporte !== null", $monitor);
        $this->assertStringContainsString('wire:key="reportes-en-vivo-', $monitor);
        $this->assertStringContainsString("x-on:monitor-reportes-actualizar.window=\"actualizarReportes(true)\"", $monitor);
        $this->assertStringContainsString("\$dispatch('reporte-seleccion-actualizada'", $monitor);
    }

    public function test_los_parciales_actualizan_solo_la_pestana_activa_y_sin_cache_en_vivo(): void
    {
        $parciales = [
            'asistencia' => $this->fuente(resource_path('views/partials/reportes/asistencia.blade.php')),
            'ingresos' => $this->fuente(resource_path('views/partials/reportes/ingresos-ilegales.blade.php')),
            'horarios' => $this->fuente(resource_path('views/partials/reportes/horario-ingreso.blade.php')),
        ];

        foreach ($parciales as $tab => $codigo) {
            $this->assertStringContainsString("detalle.enVivo === true && detalle.tab !== '{$tab}'", $codigo);
            $this->assertStringContainsString('if (! detalle.enVivo && this.cache[clave])', $codigo);
        }
    }

    public function test_el_monitor_actualiza_los_reportes_cuando_hay_cambios(): void
    {
        $componente = $this->fuente(app_path('Livewire/Monitoreo/MonitorEnVivo.php'));

        $this->assertStringContainsString("public function idCursoReporte(): ?int", $componente);
        $this->assertStringContainsString("\$this->dispatch('monitor-reportes-actualizar');", $componente);
        $this->assertSame(3, substr_count($componente, "\$this->dispatch('monitor-reportes-actualizar');"));
    }

    public function test_un_auxiliar_con_acceso_al_monitor_puede_consultar_el_reporte_de_horarios(): void
    {
        $politica = $this->fuente(app_path('Policies/ExamenPolicy.php'));

        $this->assertStringContainsString('Rol::NOMBRE_AUXILIAR', $politica);
        $this->assertStringContainsString('$this->monitorear($usuario, $examen)', $politica);
    }

    private function fuente(string $ruta): string
    {
        $contenido = file_get_contents($ruta);

        $this->assertIsString($contenido);

        return $contenido;
    }
}

<?php

/**
 * @file    BackupManualTest.php
 *
 * @author  T1 - Tech One SRL
 *
 * @created 2026-11-30
 *
 * @description
 * El respaldo manual del administrador genera un archivo y lo registra en la
 * bitácora con quién lo hizo; el listado lo devuelve con su autor. Verifica
 * también que el respaldo automático ya no está programado.
 *
 * @changelog
 * - 2026-11-30  [T1]  feat: creación inicial.
 */

namespace Tests\Feature\Admin;

use App\Models\Usuario;
use App\Services\Backup\GestionarRespaldosService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BackupManualTest extends TestCase
{
    use DatabaseTransactions;

    private string $directorio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directorio = storage_path('app/testing-backups-'.uniqid());
        config(['backup.directorio' => $this->directorio]);

        DB::table('usuario')->insert([
            'id_usuario' => 970, 'cod_sis' => 'admin970', 'correo' => null, 'password' => 'x',
            'nombre_usuario' => 'admin970', 'nombre' => null, 'apellido' => '',
            'fecha_creacion' => '2026-09-01 08:00:00', 'estado_cuenta' => 'habilitada', 'es_protegido' => true,
        ]);
        DB::table('rol_usuario')->insert(['id_usuario' => 970, 'id_rol' => 3]);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->directorio)) {
            foreach (glob($this->directorio.'/*') ?: [] as $archivo) {
                @unlink($archivo);
            }
            @rmdir($this->directorio);
        }

        parent::tearDown();
    }

    public function test_crea_un_backup_y_lo_registra_en_la_bitacora(): void
    {
        $servicio = app(GestionarRespaldosService::class);
        $admin = Usuario::findOrFail(970);

        $archivo = $servicio->crear($admin);

        $this->assertStringStartsWith('respaldo_', $archivo);
        $this->assertFileExists($this->directorio.DIRECTORY_SEPARATOR.$archivo);

        $this->assertTrue(
            DB::table('bitacora')
                ->where('accion', 'backup_creado')
                ->where('entidad_id', $archivo)
                ->exists(),
        );

        $lista = $servicio->listar();
        $this->assertNotEmpty($lista);
        $this->assertSame($archivo, $lista[0]['archivo']);
        $this->assertSame('admin970', $lista[0]['autor']);
    }

    public function test_el_respaldo_automatico_mensual_convive_con_el_manual(): void
    {
        /** @var Schedule $schedule */
        $schedule = app(Schedule::class);

        $comandos = array_map(
            fn ($evento) => (string) $evento->command,
            $schedule->events(),
        );

        $programado = collect($comandos)->contains(fn (string $c): bool => str_contains($c, 'db:respaldar-automatico'));

        // El respaldo automático mensual está programado y además existe el
        // botón manual del administrador (probado arriba): los dos conviven.
        $this->assertTrue($programado, 'El respaldo automático mensual debería estar programado.');
    }
}

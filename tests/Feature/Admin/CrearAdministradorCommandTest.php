<?php

/**
 * @file    CrearAdministradorCommandTest.php
 *
 * @author  T1 - Tech One SRL
 *
 * @created 2026-11-30
 *
 * @description
 * El comando `admin:crear` crea el administrador protegido (sin correo, con rol
 * administrador y `es_protegido`), y es idempotente: correrlo otra vez no crea
 * un segundo administrador.
 *
 * @changelog
 * - 2026-11-30  [T1]  feat: creación inicial.
 */

namespace Tests\Feature\Admin;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CrearAdministradorCommandTest extends TestCase
{
    use DatabaseTransactions;

    public function test_crea_el_administrador_protegido_sin_correo(): void
    {
        $this->artisan('admin:crear', ['--usuario' => 'admintest'])->assertSuccessful();

        $admin = Usuario::query()->where('nombre_usuario', 'admintest')->firstOrFail();

        $this->assertTrue($admin->es_protegido);
        $this->assertNull($admin->correo);
        $this->assertSame('admintest', $admin->cod_sis);
        $this->assertSame('habilitada', $admin->estado_cuenta);
        $this->assertTrue($admin->esAdministrador());
    }

    public function test_es_idempotente_no_crea_un_segundo_administrador(): void
    {
        $this->artisan('admin:crear', ['--usuario' => 'admintest'])->assertSuccessful();
        $this->artisan('admin:crear', ['--usuario' => 'admintest'])->assertSuccessful();

        $protegidos = DB::table('usuario')->where('es_protegido', true)->count();

        $this->assertSame(1, $protegidos);
    }
}

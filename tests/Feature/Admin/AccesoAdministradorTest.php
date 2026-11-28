<?php

/**
 * @file    AccesoAdministradorTest.php
 *
 * @author  T1 - Tech One SRL
 *
 * @created 2026-11-30
 *
 * @description
 * Acceso al panel del administrador: el admin inicia sesión con usuario y
 * contraseña (sin correo) y entra a sus vistas; docentes y auxiliares reciben
 * 403 en las rutas del admin (también por URL), y el admin recibe 403 en las
 * vistas de docente. El login de docentes/auxiliares sigue funcionando.
 *
 * @changelog
 * - 2026-11-30  [T1]  feat: creación inicial.
 */

namespace Tests\Feature\Admin;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccesoAdministradorTest extends TestCase
{
    use DatabaseTransactions;

    private const ADMIN = 950;

    private const DOCENTE = 951;

    private const AUXILIAR = 952;

    private const CLAVE = 'secreto123';

    protected function setUp(): void
    {
        parent::setUp();

        $clave = Hash::make(self::CLAVE);

        // El administrador: solo usuario y contraseña, sin correo, protegido.
        DB::table('usuario')->insert([
            'id_usuario' => self::ADMIN,
            'cod_sis' => 'admin',
            'correo' => null,
            'password' => $clave,
            'nombre_usuario' => 'admin',
            'nombre' => null,
            'apellido' => '',
            'fecha_creacion' => '2026-09-01 08:00:00',
            'estado_cuenta' => 'habilitada',
            'es_protegido' => true,
        ]);

        DB::table('usuario')->insert([
            $this->fila(self::DOCENTE, 'DOC950', 'doc.prueba', 'doc950@umss.edu', $clave),
            $this->fila(self::AUXILIAR, 'AUX950', 'aux.prueba', 'aux950@ejemplo.com', $clave),
        ]);

        DB::table('rol_usuario')->insert([
            ['id_usuario' => self::ADMIN, 'id_rol' => 3],
            ['id_usuario' => self::DOCENTE, 'id_rol' => 1],
            ['id_usuario' => self::AUXILIAR, 'id_rol' => 2],
        ]);
    }

    public function test_el_admin_ingresa_con_usuario_y_contrasena_sin_correo(): void
    {
        $this->postJson(route('api.auth.login'), ['nombreUsuario' => 'admin', 'contrasena' => self::CLAVE])
            ->assertOk();

        $this->assertAuthenticatedAs(Usuario::findOrFail(self::ADMIN));
    }

    public function test_el_admin_entra_a_sus_vistas(): void
    {
        $this->actingAs(Usuario::findOrFail(self::ADMIN));

        // El admin no tiene inicio: /admin redirige a Usuarios.
        $this->get('/admin')->assertRedirect(route('admin.usuarios'));
        $this->get(route('admin.usuarios'))->assertOk();
        $this->get(route('admin.usuarios.crear'))->assertOk();
        $this->get(route('admin.roles'))->assertOk();
        $this->get(route('admin.bitacora'))->assertOk();
        $this->get(route('admin.reportes.docentes'))->assertOk();
        $this->get(route('admin.reportes.cursos'))->assertOk();
        $this->get(route('admin.reportes.sistema'))->assertOk();
        $this->get(route('admin.backups'))->assertOk();
        // El admin también tiene la bandeja de notificaciones (solo lectura).
        $this->get(route('notificaciones'))->assertOk();
    }

    public function test_un_docente_recibe_403_en_el_panel_admin(): void
    {
        $this->actingAs(Usuario::findOrFail(self::DOCENTE));

        $this->get('/admin')->assertForbidden();
        $this->get(route('admin.usuarios'))->assertForbidden();
        $this->get(route('admin.bitacora'))->assertForbidden();
        $this->get(route('admin.reportes.docentes'))->assertForbidden();
        $this->get(route('admin.reportes.sistema'))->assertForbidden();
        $this->get(route('admin.backups'))->assertForbidden();
    }

    public function test_un_auxiliar_recibe_403_en_el_panel_admin(): void
    {
        $this->actingAs(Usuario::findOrFail(self::AUXILIAR));

        $this->get('/admin')->assertForbidden();
        $this->get(route('admin.usuarios'))->assertForbidden();
    }

    public function test_el_admin_no_entra_a_las_vistas_de_docente(): void
    {
        $this->actingAs(Usuario::findOrFail(self::ADMIN));

        $this->get(route('cursos'))->assertForbidden();
        $this->get(route('docentes'))->assertForbidden();
    }

    /**
     * @return array<string, mixed>
     */
    private function fila(int $id, string $codSis, string $usuario, string $correo, string $clave): array
    {
        return [
            'id_usuario' => $id,
            'cod_sis' => $codSis,
            'correo' => $correo,
            'password' => $clave,
            'nombre_usuario' => $usuario,
            'nombre' => 'Nombre',
            'apellido' => 'Apellido',
            'fecha_creacion' => '2026-09-01 08:00:00',
            'estado_cuenta' => 'habilitada',
        ];
    }
}

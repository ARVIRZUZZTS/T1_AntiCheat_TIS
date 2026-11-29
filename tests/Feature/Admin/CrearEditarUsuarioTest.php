<?php

/**
 * @file    CrearEditarUsuarioTest.php
 *
 * @author  T1 - Tech One SRL
 *
 * @created 2026-11-30
 *
 * @description
 * El administrador crea docentes (habilitados, con contraseña mostrada una vez)
 * y auxiliares (reutiliza el alta de auxiliares), y edita nombre/apellido/correo
 * de un usuario. No puede editar al administrador protegido. Todo queda en la
 * bitácora.
 *
 * @changelog
 * - 2026-11-30  [T1]  feat: creación inicial.
 */

namespace Tests\Feature\Admin;

use App\Models\Usuario;
use App\Services\Usuario\CrearUsuarioAdminService;
use App\Support\DTO\DatosNuevoAuxiliar;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CrearEditarUsuarioTest extends TestCase
{
    use DatabaseTransactions;

    private const ADMIN = 980;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('usuario')->insert([
            'id_usuario' => self::ADMIN, 'cod_sis' => 'admin980', 'correo' => null, 'password' => Hash::make('x'),
            'nombre_usuario' => 'admin980', 'nombre' => null, 'apellido' => '',
            'fecha_creacion' => '2026-09-01 08:00:00', 'estado_cuenta' => 'habilitada', 'es_protegido' => true,
        ]);
        DB::table('rol_usuario')->insert(['id_usuario' => self::ADMIN, 'id_rol' => 3]);
    }

    public function test_el_admin_crea_un_docente_habilitado(): void
    {
        $resultado = app(CrearUsuarioAdminService::class)->crearDocente(
            Usuario::findOrFail(self::ADMIN), 'Nuevo', 'Docente', 'nuevo.docente@umss.edu',
        );

        $docente = $resultado['usuario'];

        $this->assertNotSame('', $resultado['password']);
        $this->assertSame('habilitada', $docente->estado_cuenta);
        $this->assertFalse($docente->es_protegido);
        $this->assertTrue($docente->fresh()->esDocente());
        $this->assertTrue(
            DB::table('bitacora')->where('accion', 'usuario_creado')->where('entidad_id', (string) $docente->id_usuario)->exists(),
        );
    }

    public function test_el_admin_crea_un_auxiliar_umss(): void
    {
        $resultado = app(CrearUsuarioAdminService::class)->crearAuxiliar(
            Usuario::findOrFail(self::ADMIN), 'Aux', 'Nuevo', 'aux.nuevo980@ejemplo.com',
            DatosNuevoAuxiliar::TIPO_UMSS, 'SIS980', '',
        );

        $this->assertTrue($resultado->auxiliar->fresh()->esAuxiliar());
        $this->assertSame('SIS980', $resultado->auxiliar->cod_sis);
    }

    public function test_el_admin_edita_el_correo_de_un_docente(): void
    {
        $servicio = app(CrearUsuarioAdminService::class);
        $admin = Usuario::findOrFail(self::ADMIN);

        $creado = $servicio->crearDocente($admin, 'Edi', 'Table', 'edi.table@umss.edu')['usuario'];

        $servicio->editar($admin, $creado->fresh(), 'Edi', 'Table', 'nuevo.correo@umss.edu');

        $this->assertSame('nuevo.correo@umss.edu', $creado->fresh()->correo);
        $this->assertTrue(
            DB::table('bitacora')->where('accion', 'usuario_editado')->where('entidad_id', (string) $creado->id_usuario)->exists(),
        );
    }

    public function test_no_se_puede_editar_al_administrador_protegido(): void
    {
        $this->expectException(AuthorizationException::class);

        app(CrearUsuarioAdminService::class)->editar(
            Usuario::findOrFail(self::ADMIN), Usuario::findOrFail(self::ADMIN), 'X', 'Y', 'x@y.com',
        );
    }

    public function test_un_docente_no_entra_a_crear_usuario(): void
    {
        DB::table('usuario')->insert([
            'id_usuario' => 981, 'cod_sis' => 'DOC981', 'correo' => 'doc981@umss.edu', 'password' => Hash::make('x'),
            'nombre_usuario' => 'doc981', 'nombre' => 'Doc', 'apellido' => 'Uno',
            'fecha_creacion' => '2026-09-01 08:00:00', 'estado_cuenta' => 'habilitada', 'es_protegido' => false,
        ]);
        DB::table('rol_usuario')->insert(['id_usuario' => 981, 'id_rol' => 1]);

        $this->actingAs(Usuario::findOrFail(981))
            ->get(route('admin.usuarios.crear'))
            ->assertForbidden();
    }
}

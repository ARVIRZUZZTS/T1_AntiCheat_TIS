<?php

/**
 * @file    ProteccionAdministradorTest.php
 *
 * @author  T1 - Tech One SRL
 *
 * @created 2026-11-30
 *
 * @description
 * Protección del administrador en el servidor (Policy + Service): el usuario
 * protegido no se puede eliminar, deshabilitar ni perder el rol, y nadie puede
 * actuar sobre sí mismo. El administrador sí puede deshabilitar y volver a
 * habilitar a un docente o auxiliar, y queda en la bitácora.
 *
 * La protección vale además a nivel de base con triggers (defensa en
 * profundidad), que no se ejercitan aquí para no abortar la transacción del
 * test; se prueban las reglas del servidor, que es la autorización primaria.
 *
 * @changelog
 * - 2026-11-30  [T1]  feat: creación inicial.
 */

namespace Tests\Feature\Admin;

use App\Enums\EstadoCuenta;
use App\Models\Usuario;
use App\Services\Usuario\GestionarUsuarioService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProteccionAdministradorTest extends TestCase
{
    use DatabaseTransactions;

    private const ADMIN = 960;

    private const DOCENTE = 961;

    protected function setUp(): void
    {
        parent::setUp();

        $clave = Hash::make('secreto123');

        DB::table('usuario')->insert([
            [
                'id_usuario' => self::ADMIN, 'cod_sis' => 'admin960', 'correo' => null, 'password' => $clave,
                'nombre_usuario' => 'admin960', 'nombre' => null, 'apellido' => '',
                'fecha_creacion' => '2026-09-01 08:00:00', 'estado_cuenta' => 'habilitada', 'es_protegido' => true,
            ],
            [
                'id_usuario' => self::DOCENTE, 'cod_sis' => 'DOC960', 'correo' => 'doc960@umss.edu', 'password' => $clave,
                'nombre_usuario' => 'doc960', 'nombre' => 'Doc', 'apellido' => 'Prueba',
                'fecha_creacion' => '2026-09-01 08:00:00', 'estado_cuenta' => 'habilitada', 'es_protegido' => false,
            ],
        ]);

        DB::table('rol_usuario')->insert([
            ['id_usuario' => self::ADMIN, 'id_rol' => 3],
            ['id_usuario' => self::DOCENTE, 'id_rol' => 1],
        ]);
    }

    public function test_no_se_puede_deshabilitar_al_administrador_protegido(): void
    {
        $this->expectException(AuthorizationException::class);

        app(GestionarUsuarioService::class)->deshabilitar(
            Usuario::findOrFail(self::ADMIN),
            Usuario::findOrFail(self::ADMIN),
        );
    }

    public function test_un_admin_no_puede_eliminarse_a_si_mismo(): void
    {
        // Otro administrador no protegido, para separar la regla "sobre sí mismo".
        DB::table('usuario')->insert([
            'id_usuario' => 962, 'cod_sis' => 'admin962', 'correo' => null, 'password' => Hash::make('x'),
            'nombre_usuario' => 'admin962', 'nombre' => null, 'apellido' => '',
            'fecha_creacion' => '2026-09-01 08:00:00', 'estado_cuenta' => 'habilitada', 'es_protegido' => false,
        ]);
        DB::table('rol_usuario')->insert(['id_usuario' => 962, 'id_rol' => 3]);

        $this->expectException(AuthorizationException::class);

        app(GestionarUsuarioService::class)->eliminar(
            Usuario::findOrFail(962),
            Usuario::findOrFail(962),
        );
    }

    public function test_el_trigger_de_bd_impide_eliminar_al_protegido(): void
    {
        // Defensa en profundidad: aunque se intente borrar la fila directamente,
        // el trigger de la base lo rechaza. Es la última operación del test: la
        // excepción aborta la transacción y no se consulta nada después.
        $this->expectException(QueryException::class);

        DB::table('usuario')->where('id_usuario', self::ADMIN)->delete();
    }

    public function test_el_admin_deshabilita_y_vuelve_a_habilitar_a_un_docente(): void
    {
        $servicio = app(GestionarUsuarioService::class);
        $admin = Usuario::findOrFail(self::ADMIN);

        $servicio->deshabilitar($admin, Usuario::findOrFail(self::DOCENTE));
        $this->assertSame(
            EstadoCuenta::Deshabilitada->value,
            Usuario::findOrFail(self::DOCENTE)->estado_cuenta,
        );

        $servicio->habilitar($admin, Usuario::findOrFail(self::DOCENTE));
        $this->assertSame(
            EstadoCuenta::Habilitada->value,
            Usuario::findOrFail(self::DOCENTE)->estado_cuenta,
        );

        // La acción quedó en la bitácora.
        $this->assertTrue(
            DB::table('bitacora')
                ->where('accion', 'usuario_deshabilitado')
                ->where('entidad_id', (string) self::DOCENTE)
                ->exists(),
        );
    }
}

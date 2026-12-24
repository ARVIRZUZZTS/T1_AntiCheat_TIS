<?php

/**
 * @file    DetalleIncidenciaTest.php
 *
 * @author  Alisson D. Alvarado <alvaradoalissondalet@gmail.com>
 *
 * @created 2026-10-09
 *
 * @updated 2026-10-11
 * @updated 2026-10-24
 * @updated 2026-10-25
 * @updated 2026-10-26
 * @updated 2026-11-07
 *
 * @description Pruebas HTTP con SQLite en memoria, sin usar Supabase, del
 * endpoint GET /api/incidencias/{idIncidencia}: datos completos del detalle
 * y error controlado cuando la incidencia no existe.
 *
 * @changelog
 * - 2026-10-09  [Alisson D. Alvarado]  test: cubrir detalle encontrado, 404 e invitado.
 * - 2026-10-10  [Valery D. Ortuno P]  test: el motivo de la incidencia de prueba
 *   usa el valor con espacios, que es el que tiene el enum `Motivo` desde que
 *   se alineó con PostgreSQL; con guiones bajos el modelo no lo podía leer.
 * - 2026-10-11  [OchoaCesar]  test: el fixture de `motivo` se alinea al enum
 *   vigente con espacios (`copia o intercambio de respuestas`); el valor con
 *   guiones bajos ya no es un backing value válido y el cast del modelo lanzaba
 *   ValueError.
 * - 2026-10-24  [Valery D. Ortuno P]  test: `central_riesgo` del esquema de
 *   prueba suma `id_curso`; el detalle trae `curso`, `materia` y `grupo` del
 *   curso registrado y el estado sale del tipo de infracción (tramposo =
 *   Confirmado aunque `estado_incidencia` diga Pendiente).
 * - 2026-10-25  [Valery D. Ortuno P]  test: el detalle trae
 *   `estudiante_verificado` y el esquema de prueba suma `estudiante.verificado`;
 *   las etiquetas de motivo van sin acentos (HU 5).
 * - 2026-10-26  [Valery D. Ortuno P]  test: el esquema de prueba ya no
 *   tiene `estado_incidencia` ni `id_confirmador`, eliminadas de la base.
 * - 2026-11-07  [Valery D. Ortuno P]  test: el detalle trae
 *   `numero_incidencia`.
 * - 2026-11-07  [Valery D. Ortuno P]  test: el esquema arranca con
 *   `central_riesgo.motivo` y corre la migración de motivos múltiples (que lo
 *   pasa a `central_riesgo_motivo`); el detalle trae todos los motivos.
 *
 * @see App\Http\Controllers\Api\DetalleIncidenciaController
 * @see App\Services\CentralRiesgo\ConsultarDetalleIncidenciaService
 */

namespace Tests\Feature\CentralRiesgo;

use App\Models\Usuario;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DetalleIncidenciaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.connections.incidencias_pruebas' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ]]);
        DB::setDefaultConnection('incidencias_pruebas');
        $this->crearEsquema();
        $this->crearDatos();

        // Como Supabase antes de la migración: el motivo en la columna. La
        // migración lo pasa a `central_riesgo_motivo`.
        (require database_path('migrations/2026_11_07_000001_motivos_multiples_incidencia.php'))->up();
    }

    protected function tearDown(): void
    {
        DB::purge('incidencias_pruebas');
        parent::tearDown();
    }

    /** @throws \Throwable Si el detalle no trae todos los campos del contrato. */
    public function test_devuelve_el_detalle_completo_de_la_incidencia(): void
    {
        $this->actingAs(Usuario::findOrFail(1), 'web')
            ->getJson('/api/incidencias/1')
            ->assertOk()
            ->assertExactJson([
                'datos' => [
                    'id_registro' => 1,
                    'estudiante_nombre' => 'María Gómez',
                    'sis_estudiante' => '20181111111',
                    'numero_incidencia' => 1,
                    'estudiante_verificado' => true,
                    'motivo' => 'Copia o intercambio de respuestas',
                    'motivos' => ['Copia o intercambio de respuestas'],
                    'curso' => 'Matemática Discreta - Grupo 3',
                    'materia' => 'Matemática Discreta',
                    'grupo' => '3',
                    'reportado_por' => 'Luis Rojas',
                    'reportado_por_rol' => 'auxiliar',
                    'fecha_registro' => '2026-10-05 10:30:00',
                    'estado' => 'Confirmado',
                    'descripcion' => 'Copia visible desde el celular en el momento del examen.',
                    'evidencia_url' => null,
                ],
                'mensaje' => 'Detalle de la incidencia obtenido correctamente.',
            ]);
    }

    /** @throws \Throwable Si el detalle no muestra todos los motivos de la incidencia. */
    public function test_el_detalle_trae_todos_los_motivos(): void
    {
        DB::table('central_riesgo_motivo')->insert(['id_registro' => 1, 'motivo' => 'uso de dispositivos electronicos']);

        $this->actingAs(Usuario::findOrFail(1), 'web')
            ->getJson('/api/incidencias/1')
            ->assertOk()
            ->assertJsonPath('datos.motivo', 'Uso de dispositivos electronicos no autorizados · Copia o intercambio de respuestas')
            ->assertJsonPath('datos.motivos', [
                'Uso de dispositivos electronicos no autorizados',
                'Copia o intercambio de respuestas',
            ]);
    }

    /** @throws \Throwable Si una incidencia inexistente no responde con error controlado. */
    public function test_devuelve_404_con_mensaje_cuando_la_incidencia_no_existe(): void
    {
        $this->actingAs(Usuario::findOrFail(1), 'web')
            ->getJson('/api/incidencias/999')
            ->assertNotFound()
            ->assertExactJson(['mensaje' => 'La incidencia no existe.']);
    }

    /** @throws \Throwable Si un invitado puede leer el detalle de una incidencia. */
    public function test_requiere_autenticacion(): void
    {
        $this->getJson('/api/incidencias/1')->assertUnauthorized();
    }

    public function test_devuelve_la_evidencia_binaria_como_imagen_autenticada(): void
    {
        $contenido = "\x89PNG\r\n\x1a\nprueba";
        DB::table('central_riesgo_evidencia')->insert([
            'id_registro' => 1,
            'contenido' => $contenido,
            'mime_type' => 'image/png',
            'nombre_archivo' => 'evidencia.png',
            'created_at' => now(),
        ]);

        $this->actingAs(Usuario::findOrFail(1), 'web')
            ->getJson('/api/incidencias/1')
            ->assertOk()
            ->assertJsonPath('datos.evidencia_url', route('api.incidencias.evidencia', ['idIncidencia' => 1]));

        $respuesta = $this->actingAs(Usuario::findOrFail(1), 'web')
            ->get(route('api.incidencias.evidencia', ['idIncidencia' => 1]));

        $respuesta->assertOk();
        $this->assertSame('image/png', $respuesta->headers->get('Content-Type'));
        $this->assertSame('inline', $respuesta->headers->get('Content-Disposition'));
        $this->assertSame((string) strlen($contenido), $respuesta->headers->get('Content-Length'));
        $this->assertSame($contenido, $respuesta->getContent());
    }

    public function test_la_evidencia_requiere_autenticacion(): void
    {
        $this->getJson('/api/incidencias/1/evidencia')->assertUnauthorized();
    }

    public function test_devuelve_404_cuando_la_incidencia_no_tiene_fila_de_evidencia(): void
    {
        $this->actingAs(Usuario::findOrFail(1), 'web')
            ->getJson('/api/incidencias/1/evidencia')
            ->assertNotFound()
            ->assertExactJson(['mensaje' => 'La incidencia no tiene evidencia.']);
    }

    public function test_devuelve_404_cuando_la_evidencia_esta_vacia(): void
    {
        DB::table('central_riesgo_evidencia')->insert([
            'id_registro' => 1,
            'contenido' => '',
            'mime_type' => 'image/png',
            'nombre_archivo' => 'evidencia.png',
            'created_at' => now(),
        ]);

        $this->actingAs(Usuario::findOrFail(1), 'web')
            ->getJson('/api/incidencias/1/evidencia')
            ->assertNotFound()
            ->assertExactJson(['mensaje' => 'La incidencia no tiene evidencia.']);
    }

    public function test_devuelve_404_cuando_el_mime_de_la_evidencia_no_esta_permitido(): void
    {
        DB::table('central_riesgo_evidencia')->insert([
            'id_registro' => 1,
            'contenido' => "\x89PNG\r\n\x1a\nprueba",
            'mime_type' => 'image/svg+xml',
            'nombre_archivo' => 'evidencia.svg',
            'created_at' => now(),
        ]);

        $this->actingAs(Usuario::findOrFail(1), 'web')
            ->getJson('/api/incidencias/1/evidencia')
            ->assertNotFound()
            ->assertExactJson(['mensaje' => 'La incidencia no tiene evidencia.']);
    }

    private function crearEsquema(): void
    {
        Schema::create('usuario', function (Blueprint $tabla): void {
            $tabla->integer('id_usuario')->primary();
            $tabla->string('cod_sis');
            $tabla->string('password');
            $tabla->string('nombre_usuario');
            $tabla->string('apellido');
        });
        Schema::create('rol', function (Blueprint $tabla): void {
            $tabla->integer('id_rol')->primary();
            $tabla->string('nombre_rol');
        });
        Schema::create('rol_usuario', function (Blueprint $tabla): void {
            $tabla->integer('id_usuario');
            $tabla->integer('id_rol');
            $tabla->foreign('id_usuario')->references('id_usuario')->on('usuario');
            $tabla->foreign('id_rol')->references('id_rol')->on('rol');
        });
        Schema::create('estudiante', function (Blueprint $tabla): void {
            $tabla->string('sis_estudiante')->primary();
            $tabla->string('nombre_estudiante');
            $tabla->string('apellido_estudiante');
            $tabla->string('carrera')->nullable();
            $tabla->boolean('verificado')->default(true);
        });
        Schema::create('curso', function (Blueprint $tabla): void {
            $tabla->integer('id_curso')->primary();
            $tabla->string('nombre_curso');
            $tabla->integer('sis_doc');
            $tabla->foreign('sis_doc')->references('id_usuario')->on('usuario');
        });
        Schema::create('examen', function (Blueprint $tabla): void {
            $tabla->integer('id_examen')->primary();
        });
        Schema::create('examen_curso', function (Blueprint $tabla): void {
            $tabla->integer('id_examen');
            $tabla->integer('id_curso');
            $tabla->foreign('id_examen')->references('id_examen')->on('examen');
            $tabla->foreign('id_curso')->references('id_curso')->on('curso');
        });
        Schema::create('estudiante_curso', function (Blueprint $tabla): void {
            $tabla->string('sis_estudiante');
            $tabla->integer('id_curso');
        });
        Schema::create('central_riesgo', function (Blueprint $tabla): void {
            $tabla->integer('id_registro')->primary();
            $tabla->integer('id_examen');
            $tabla->integer('id_curso')->nullable();
            $tabla->string('sis_estudiante');
            $tabla->integer('id_registrador');
            $tabla->string('motivo')->nullable();
            $tabla->string('detalle_motivo')->nullable();
            $tabla->dateTime('fecha_registro');
            $tabla->string('tipo_infraccion');
            $tabla->foreign('id_examen')->references('id_examen')->on('examen');
            $tabla->foreign('sis_estudiante')->references('sis_estudiante')->on('estudiante');
            $tabla->foreign('id_registrador')->references('id_usuario')->on('usuario');
        });
        Schema::create('central_riesgo_evidencia', function (Blueprint $tabla): void {
            $tabla->integer('id_registro')->primary();
            $tabla->binary('contenido');
            $tabla->string('mime_type', 100);
            $tabla->string('nombre_archivo', 255)->nullable();
            $tabla->dateTime('created_at');
        });
    }

    private function crearDatos(): void
    {
        DB::table('usuario')->insert([
            ['id_usuario' => 1, 'cod_sis' => 'DOC1', 'password' => 'solo-pruebas', 'nombre_usuario' => 'Ana', 'apellido' => 'Perez'],
            ['id_usuario' => 2, 'cod_sis' => 'AUX1', 'password' => 'solo-pruebas', 'nombre_usuario' => 'Luis', 'apellido' => 'Rojas'],
        ]);
        DB::table('rol')->insertOrIgnore([
            ['id_rol' => 1, 'nombre_rol' => 'docente'], ['id_rol' => 2, 'nombre_rol' => 'auxiliar'],
        ]);
        DB::table('rol_usuario')->insert([
            ['id_usuario' => 1, 'id_rol' => 1], ['id_usuario' => 2, 'id_rol' => 2],
        ]);
        DB::table('estudiante')->insert([
            'sis_estudiante' => '20181111111',
            'nombre_estudiante' => 'María',
            'apellido_estudiante' => 'Gómez',
            'carrera' => 'Ing. de Sistemas',
        ]);
        DB::table('curso')->insert([
            'id_curso' => 1, 'nombre_curso' => 'Matemática Discreta - Grupo 3', 'sis_doc' => 1,
        ]);
        DB::table('estudiante_curso')->insert(['sis_estudiante' => '20181111111', 'id_curso' => 1]);
        DB::table('examen')->insert(['id_examen' => 1]);
        DB::table('examen_curso')->insert(['id_examen' => 1, 'id_curso' => 1]);
        DB::table('central_riesgo')->insert([
            'id_registro' => 1,
            'id_examen' => 1,
            'id_curso' => 1,
            'sis_estudiante' => '20181111111',
            'id_registrador' => 2,
            'motivo' => 'copia o intercambio de respuestas',
            'detalle_motivo' => 'Copia visible desde el celular en el momento del examen.',
            'fecha_registro' => '2026-10-05 10:30:00',
            'tipo_infraccion' => 'tramposo',
        ]);
    }
}

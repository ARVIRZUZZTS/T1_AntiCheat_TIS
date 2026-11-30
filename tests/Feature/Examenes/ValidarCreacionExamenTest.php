<?php

namespace Tests\Feature\Examenes;

use App\Enums\TipoExamen;
use App\Models\Examen;
use App\Models\Rol;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ValidarCreacionExamenTest extends TestCase
{
    private const DOCENTE = 998001;

    private const CURSO = 998101;

    private const AMBIENTE = 998201;

    private const MATERIAL = 998301;

    private const NORMA = 998401;

    private const TIPO_EXAMEN = 998501;

    private const FECHA = '29/11/2026';

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.connections.validar_examen' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => false,
        ]]);
        DB::setDefaultConnection('validar_examen');
        $this->travelTo(Carbon::parse('2026-11-28 08:00:00'));
        $this->crearEsquema();
        $this->crearDatosBase();
        Cache::flush();
        $this->actingAs(Usuario::query()->findOrFail(self::DOCENTE));
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        DB::purge('validar_examen');

        parent::tearDown();
    }

    public function test_la_prevalidacion_rechaza_datos_invalidos_sin_crear_el_examen(): void
    {
        $respuesta = $this->postJson(route('api.examenes.validar', self::CURSO), [
            'tipo_examen' => '',
            'nombre_examen' => '',
            'fecha' => '',
            'hora_inicio' => '',
            'duracion' => '',
            'ambientes' => [],
            'cursos' => [self::CURSO],
        ]);

        $respuesta->assertUnprocessable()
            ->assertJsonValidationErrors(['tipo_examen', 'fecha', 'hora_inicio', 'duracion', 'ambientes'])
            ->assertJsonFragment(['tipo_examen' => ['Seleccione el tipo de examen.']]);
        $this->assertSame(0, Examen::query()->count());
    }

    public function test_la_prevalidacion_rechaza_otro_sin_nombre_aun_con_examen_en_la_misma_fecha(): void
    {
        $this->crearExamenExistente(998901, '2026-11-29 12:00:00');

        $respuesta = $this->postJson(route('api.examenes.validar', self::CURSO), $this->datosValidos([
            'nombre_examen' => '',
        ]));

        $respuesta->assertUnprocessable()
            ->assertJsonValidationErrors('nombre_examen')
            ->assertJsonFragment(['nombre_examen' => ['Ingrese el nombre del examen.']]);
        $this->assertSame(1, Examen::query()->count());
    }

    public function test_la_prevalidacion_acepta_datos_validos_sin_crear_el_examen(): void
    {
        $respuesta = $this->postJson(route('api.examenes.validar', self::CURSO), $this->datosValidos());

        $respuesta->assertOk()->assertExactJson(['valido' => true]);
        $this->assertSame(0, Examen::query()->count());
    }

    public function test_la_prevalidacion_acepta_el_formulario_con_token_de_sesion(): void
    {
        $this->withSession(['_token' => 'token-de-prevalidacion']);

        $respuesta = $this->post(route('api.examenes.validar', self::CURSO), $this->datosValidos(), [
            'Accept' => 'application/json',
            'X-CSRF-TOKEN' => 'token-de-prevalidacion',
        ]);

        $respuesta->assertOk()->assertExactJson(['valido' => true]);
        $this->assertSame(0, Examen::query()->count());
    }

    public function test_la_prevalidacion_no_acepta_un_curso_inexistente(): void
    {
        $respuesta = $this->postJson(route('api.examenes.validar', 0), $this->datosValidos());

        $respuesta->assertNotFound();
        $this->assertSame(0, Examen::query()->count());
    }

    /** @param array<string, mixed> $cambios @return array<string, mixed> */
    private function datosValidos(array $cambios = []): array
    {
        return array_merge([
            'tipo_examen' => TipoExamen::Otro->value,
            'nombre_examen' => 'Examen de recuperacion',
            'fecha' => self::FECHA,
            'hora_inicio' => '08:00',
            'duracion' => 120,
            'ambientes' => [self::AMBIENTE],
            'materiales' => [self::MATERIAL],
            'normas' => [self::NORMA],
            'cursos' => [self::CURSO],
        ], $cambios);
    }

    private function crearDatosBase(): void
    {
        DB::table('rol')->insert([
            ['id_rol' => 1, 'nombre_rol' => Rol::NOMBRE_DOCENTE],
            ['id_rol' => 2, 'nombre_rol' => Rol::NOMBRE_AUXILIAR],
        ]);
        DB::table('usuario')->insert([
            'id_usuario' => self::DOCENTE,
            'cod_sis' => 'VALIDAR-DOC',
            'password' => 'x',
            'nombre_usuario' => 'Validar',
            'apellido' => 'Docente',
            'estado_cuenta' => 'habilitada',
            'puede_crear_auxiliares' => false,
            'fecha_creacion' => '2026-01-01 00:00:00',
        ]);
        DB::table('rol_usuario')->insert([
            'id_usuario' => self::DOCENTE,
            'id_rol' => 1,
        ]);
        DB::table('curso')->insert([
            'id_curso' => self::CURSO,
            'nombre_curso' => 'Curso de validacion',
            'sis_doc' => self::DOCENTE,
            'estado' => 'EnCurso',
            'fecha_creacion' => '2026-01-01',
        ]);
        DB::table('ambiente')->insert([
            'id_ambiente' => self::AMBIENTE,
            'nombre_ambiente' => 'Aula de validacion',
        ]);
        DB::table('material')->insert([
            'id_material' => self::MATERIAL,
            'descripcion' => 'Material de validacion',
        ]);
        DB::table('norma')->insert([
            'id_norma' => self::NORMA,
            'detalle_norma' => 'Norma de validacion',
        ]);
        DB::table('tipo_examen')->insert([
            'id_tipo_examen' => self::TIPO_EXAMEN,
            'nombre_tipo_examen' => TipoExamen::Otro->value,
        ]);
    }

    private function crearExamenExistente(int $idExamen, string $inicio): void
    {
        DB::table('examen')->insert([
            'id_examen' => $idExamen,
            'fecha' => substr($inicio, 0, 10),
            'hora_inicio' => substr($inicio, 11, 8),
            'duracion' => 60,
            'creador' => self::DOCENTE,
            'tipo_examen' => self::TIPO_EXAMEN,
            'nombre_examen' => 'Examen ya programado',
        ]);
        DB::table('examen_curso')->insert([
            'id_examen' => $idExamen,
            'id_curso' => self::CURSO,
        ]);
        DB::table('examen_ambiente')->insert([
            'id_examen' => $idExamen,
            'id_ambiente' => self::AMBIENTE,
        ]);
    }

    private function crearEsquema(): void
    {
        Schema::create('rol', function (Blueprint $tabla): void {
            $tabla->integer('id_rol')->primary();
            $tabla->string('nombre_rol');
        });
        Schema::create('usuario', function (Blueprint $tabla): void {
            $tabla->integer('id_usuario')->primary();
            $tabla->string('cod_sis')->nullable();
            $tabla->string('password')->nullable();
            $tabla->string('nombre_usuario')->nullable();
            $tabla->string('apellido')->nullable();
            $tabla->string('estado_cuenta')->nullable();
            $tabla->boolean('puede_crear_auxiliares')->default(false);
            $tabla->timestamp('fecha_creacion')->nullable();
        });
        Schema::create('rol_usuario', function (Blueprint $tabla): void {
            $tabla->integer('id_usuario');
            $tabla->integer('id_rol');
            $tabla->primary(['id_usuario', 'id_rol']);
        });
        Schema::create('curso', function (Blueprint $tabla): void {
            $tabla->integer('id_curso')->primary();
            $tabla->string('nombre_curso');
            $tabla->integer('sis_doc');
            $tabla->string('estado')->default('EnCurso');
            $tabla->date('fecha_creacion')->nullable();
        });
        Schema::create('tipo_gestion', function (Blueprint $tabla): void {
            $tabla->integer('id_tipo_gestion')->primary();
            $tabla->string('nombre_tipo_gestion');
        });
        Schema::create('curso_tipo_gestion', function (Blueprint $tabla): void {
            $tabla->integer('id_curso');
            $tabla->integer('id_tg');
            $tabla->integer('anio')->nullable();
            $tabla->primary(['id_curso', 'id_tg']);
        });
        Schema::create('estudiante', function (Blueprint $tabla): void {
            $tabla->string('sis_estudiante')->primary();
            $tabla->string('nombre_estudiante');
            $tabla->string('apellido_estudiante');
        });
        Schema::create('estudiante_curso', function (Blueprint $tabla): void {
            $tabla->string('sis_estudiante');
            $tabla->integer('id_curso');
            $tabla->primary(['sis_estudiante', 'id_curso']);
        });
        Schema::create('ambiente', function (Blueprint $tabla): void {
            $tabla->integer('id_ambiente')->primary();
            $tabla->string('nombre_ambiente');
        });
        Schema::create('material', function (Blueprint $tabla): void {
            $tabla->integer('id_material')->primary();
            $tabla->string('descripcion');
        });
        Schema::create('norma', function (Blueprint $tabla): void {
            $tabla->integer('id_norma')->primary();
            $tabla->string('detalle_norma');
        });
        Schema::create('tipo_examen', function (Blueprint $tabla): void {
            $tabla->integer('id_tipo_examen')->primary();
            $tabla->string('nombre_tipo_examen');
        });
        Schema::create('examen', function (Blueprint $tabla): void {
            $tabla->integer('id_examen')->primary();
            $tabla->date('fecha')->nullable();
            $tabla->string('hora_inicio')->nullable();
            $tabla->integer('duracion')->nullable();
            $tabla->integer('creador');
            $tabla->integer('tipo_examen');
            $tabla->string('nombre_examen')->nullable();
        });
        Schema::create('examen_curso', function (Blueprint $tabla): void {
            $tabla->integer('id_examen');
            $tabla->integer('id_curso');
            $tabla->primary(['id_examen', 'id_curso']);
        });
        Schema::create('examen_ambiente', function (Blueprint $tabla): void {
            $tabla->integer('id_examen');
            $tabla->integer('id_ambiente');
            $tabla->primary(['id_examen', 'id_ambiente']);
        });
    }
}

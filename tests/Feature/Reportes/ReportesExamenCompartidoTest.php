<?php

namespace Tests\Feature\Reportes;

use App\Enums\Motivo;
use App\Enums\TipoInfraccion;
use App\Services\Reporte\GenerarReporteIngresosIlegalesService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ReportesExamenCompartidoTest extends TestCase
{
    private const EXAMEN = 998201;

    private const EXAMEN_UN_CURSO = 998202;

    private const CURSO_A = 998301;

    private const CURSO_B = 998302;

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.connections.reportes_pruebas' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => false,
        ]]);
        DB::setDefaultConnection('reportes_pruebas');
        $this->crearEsquema();

        DB::table('curso')->insert([
            ['id_curso' => self::CURSO_A, 'nombre_curso' => 'Curso A'],
            ['id_curso' => self::CURSO_B, 'nombre_curso' => 'Curso B'],
        ]);
        DB::table('examen')->insert([
            ['id_examen' => self::EXAMEN],
            ['id_examen' => self::EXAMEN_UN_CURSO],
        ]);
        DB::table('examen_curso')->insert([
            ['id_examen' => self::EXAMEN, 'id_curso' => self::CURSO_A],
            ['id_examen' => self::EXAMEN, 'id_curso' => self::CURSO_B],
            ['id_examen' => self::EXAMEN_UN_CURSO, 'id_curso' => self::CURSO_A],
        ]);
        DB::table('estudiante')->insert([
            ['sis_estudiante' => '998001', 'nombre_estudiante' => 'Ana', 'apellido_estudiante' => 'A'],
            ['sis_estudiante' => '998002', 'nombre_estudiante' => 'Beto', 'apellido_estudiante' => 'B'],
            ['sis_estudiante' => '998003', 'nombre_estudiante' => 'Carla', 'apellido_estudiante' => 'C'],
            ['sis_estudiante' => '998004', 'nombre_estudiante' => 'Dora', 'apellido_estudiante' => 'D'],
        ]);
        DB::table('estudiante_examen')->insert([
            ['id_estudiante_examen' => 998401, 'sis_estudiante' => '998001', 'id_examen' => self::EXAMEN, 'id_curso' => self::CURSO_A],
            ['id_estudiante_examen' => 998402, 'sis_estudiante' => '998002', 'id_examen' => self::EXAMEN, 'id_curso' => self::CURSO_B],
        ]);
        DB::table('central_riesgo')->insert([
            [
                'id_registro' => 998501,
                'sis_estudiante' => '998001',
                'id_examen' => self::EXAMEN,
                'id_curso' => self::CURSO_A,
                'id_estudiante_examen' => 998401,
                'tipo_infraccion' => TipoInfraccion::Tramposo->value,
            ],
            [
                'id_registro' => 998502,
                'sis_estudiante' => '998002',
                'id_examen' => self::EXAMEN,
                'id_curso' => self::CURSO_B,
                'id_estudiante_examen' => 998402,
                'tipo_infraccion' => TipoInfraccion::Tramposo->value,
            ],
            [
                'id_registro' => 998503,
                'sis_estudiante' => '998003',
                'id_examen' => self::EXAMEN,
                'id_curso' => null,
                'id_estudiante_examen' => 998401,
                'tipo_infraccion' => TipoInfraccion::Tramposo->value,
            ],
            [
                'id_registro' => 998504,
                'sis_estudiante' => '998004',
                'id_examen' => self::EXAMEN,
                'id_curso' => null,
                'id_estudiante_examen' => null,
                'tipo_infraccion' => TipoInfraccion::Tramposo->value,
            ],
            [
                'id_registro' => 998505,
                'sis_estudiante' => '998003',
                'id_examen' => self::EXAMEN_UN_CURSO,
                'id_curso' => null,
                'id_estudiante_examen' => null,
                'tipo_infraccion' => TipoInfraccion::Tramposo->value,
            ],
        ]);

        foreach ([998501, 998502, 998503, 998504, 998505] as $idRegistro) {
            DB::table('central_riesgo_motivo')->insert([
                'id_registro' => $idRegistro,
                'motivo' => Motivo::Otro->value,
            ]);
        }
    }

    protected function tearDown(): void
    {
        DB::purge('reportes_pruebas');

        parent::tearDown();
    }

    public function test_las_incidencias_de_un_examen_compartido_se_separan_por_curso(): void
    {
        $servicio = app(GenerarReporteIngresosIlegalesService::class);

        $this->assertSame(['998001', '998003'], $servicio->ejecutar(self::EXAMEN, self::CURSO_A)->pluck('sis')->sort()->values()->all());
        $this->assertSame(['998002'], $servicio->ejecutar(self::EXAMEN, self::CURSO_B)->pluck('sis')->all());
        $this->assertSame(['998001', '998002', '998003', '998004'], $servicio->ejecutar(self::EXAMEN)->pluck('sis')->sort()->values()->all());
    }

    public function test_una_incidencia_sin_curso_sigue_apareciendo_en_un_examen_de_un_solo_curso(): void
    {
        $servicio = app(GenerarReporteIngresosIlegalesService::class);

        $this->assertSame(['998003'], $servicio->ejecutar(self::EXAMEN_UN_CURSO, self::CURSO_A)->pluck('sis')->all());
    }

    private function crearEsquema(): void
    {
        Schema::create('curso', function (Blueprint $tabla): void {
            $tabla->integer('id_curso')->primary();
            $tabla->string('nombre_curso');
        });
        Schema::create('examen', function (Blueprint $tabla): void {
            $tabla->integer('id_examen')->primary();
        });
        Schema::create('examen_curso', function (Blueprint $tabla): void {
            $tabla->integer('id_examen');
            $tabla->integer('id_curso');
            $tabla->primary(['id_examen', 'id_curso']);
        });
        Schema::create('estudiante', function (Blueprint $tabla): void {
            $tabla->string('sis_estudiante')->primary();
            $tabla->string('nombre_estudiante');
            $tabla->string('apellido_estudiante');
            $tabla->string('carrera')->nullable();
        });
        Schema::create('estudiante_examen', function (Blueprint $tabla): void {
            $tabla->integer('id_estudiante_examen')->primary();
            $tabla->string('sis_estudiante');
            $tabla->integer('id_examen');
            $tabla->integer('id_curso')->nullable();
        });
        Schema::create('central_riesgo', function (Blueprint $tabla): void {
            $tabla->integer('id_registro')->primary();
            $tabla->string('sis_estudiante')->nullable();
            $tabla->integer('id_examen')->nullable();
            $tabla->integer('id_curso')->nullable();
            $tabla->integer('id_estudiante_examen')->nullable();
            $tabla->integer('id_registrador')->nullable();
            $tabla->string('detalle_motivo')->nullable();
            $tabla->timestamp('fecha_registro')->nullable();
            $tabla->string('tipo_infraccion')->nullable();
        });
        Schema::create('central_riesgo_motivo', function (Blueprint $tabla): void {
            $tabla->integer('id_registro');
            $tabla->string('motivo');
        });
        Schema::create('ambiente', function (Blueprint $tabla): void {
            $tabla->integer('id_ambiente')->primary();
            $tabla->string('nombre_ambiente');
        });
        Schema::create('examen_ambiente', function (Blueprint $tabla): void {
            $tabla->integer('id_examen');
            $tabla->integer('id_ambiente');
            $tabla->primary(['id_examen', 'id_ambiente']);
        });
    }
}

<?php

namespace Tests\Feature\Reportes;

use App\Enums\Motivo;
use App\Enums\TipoInfraccion;
use App\Services\Monitoreo\GenerarReporteAsistenciaService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AsistenciaReporteCursoTest extends TestCase
{
    private const EXAMEN = 999201;

    private const CURSO_A = 999101;

    private const CURSO_B = 999102;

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
        $this->crearDatos();
    }

    protected function tearDown(): void
    {
        DB::purge('reportes_pruebas');

        parent::tearDown();
    }

    public function test_la_asistencia_filtra_las_inscripciones_por_curso(): void
    {
        $servicio = app(GenerarReporteAsistenciaService::class);

        $cursoA = $servicio->ejecutar(self::EXAMEN, idCurso: self::CURSO_A);
        $cursoB = $servicio->ejecutar(self::EXAMEN, idCurso: self::CURSO_B);
        $todos = $servicio->ejecutar(self::EXAMEN);

        $this->assertSame(['999001'], $cursoA['estudiantes']->pluck('sis')->all());
        $this->assertSame('presente', $cursoA['estudiantes']->first()['estado_asistencia']);
        $this->assertSame(['999002'], $cursoB['estudiantes']->pluck('sis')->all());
        $this->assertSame('pendiente', $cursoB['estudiantes']->first()['estado_asistencia']);
        $this->assertSame(['999001', '999002'], $todos['estudiantes']->pluck('sis')->sort()->values()->all());
    }

    private function crearDatos(): void
    {
        DB::table('tipo_examen')->insert([
            'id_tipo_examen' => 1,
            'nombre_tipo_examen' => 'primer parcial',
        ]);
        DB::table('curso')->insert([
            ['id_curso' => self::CURSO_A, 'nombre_curso' => 'Curso A'],
            ['id_curso' => self::CURSO_B, 'nombre_curso' => 'Curso B'],
        ]);
        DB::table('examen')->insert([
            'id_examen' => self::EXAMEN,
            'fecha' => '2026-11-26',
            'hora_inicio' => '08:00:00',
            'duracion' => 120,
            'creador' => 1,
            'tipo_examen' => 1,
        ]);
        DB::table('examen_curso')->insert([
            ['id_examen' => self::EXAMEN, 'id_curso' => self::CURSO_A],
            ['id_examen' => self::EXAMEN, 'id_curso' => self::CURSO_B],
        ]);
        DB::table('ambiente')->insert([
            ['id_ambiente' => 1, 'nombre_ambiente' => 'Aula A'],
            ['id_ambiente' => 2, 'nombre_ambiente' => 'Aula B'],
        ]);
        DB::table('examen_ambiente')->insert([
            ['id_examen' => self::EXAMEN, 'id_ambiente' => 1],
            ['id_examen' => self::EXAMEN, 'id_ambiente' => 2],
        ]);
        DB::table('usuario')->insert([
            'id_usuario' => 1,
            'nombre_usuario' => 'Docente',
            'apellido' => 'Prueba',
        ]);
        DB::table('estudiante')->insert([
            ['sis_estudiante' => '999001', 'nombre_estudiante' => 'Ana', 'apellido_estudiante' => 'A'],
            ['sis_estudiante' => '999002', 'nombre_estudiante' => 'Beto', 'apellido_estudiante' => 'B'],
        ]);
        DB::table('estudiante_examen')->insert([
            [
                'id_estudiante_examen' => 1,
                'sis_estudiante' => '999001',
                'id_examen' => self::EXAMEN,
                'id_curso' => self::CURSO_A,
                'estado' => 'habilitado',
            ],
            [
                'id_estudiante_examen' => 2,
                'sis_estudiante' => '999002',
                'id_examen' => self::EXAMEN,
                'id_curso' => self::CURSO_B,
                'estado' => 'habilitado',
            ],
        ]);
        DB::table('estudiante_examen_ambiente')->insert([
            ['id_ee' => 1, 'id_ambiente' => 1],
            ['id_ee' => 2, 'id_ambiente' => 2],
        ]);
        DB::table('registro_asistencia')->insert([
            'id_ingreso' => 1,
            'hora_ingreso' => '08:05:00',
            'id_examen' => self::EXAMEN,
            'id_estudiante' => '999001',
            'id_estudiante_examen' => 1,
            'id_registrador' => 1,
            'id_ambiente' => 1,
        ]);
        DB::table('central_riesgo')->insert([
            'id_registro' => 1,
            'sis_estudiante' => '999001',
            'id_examen' => self::EXAMEN,
            'id_curso' => self::CURSO_A,
            'tipo_infraccion' => TipoInfraccion::Tramposo->value,
        ]);
        DB::table('central_riesgo_motivo')->insert([
            'id_registro' => 1,
            'motivo' => Motivo::Otro->value,
        ]);
    }

    private function crearEsquema(): void
    {
        Schema::create('tipo_examen', function (Blueprint $tabla): void {
            $tabla->integer('id_tipo_examen')->primary();
            $tabla->string('nombre_tipo_examen');
        });
        Schema::create('curso', function (Blueprint $tabla): void {
            $tabla->integer('id_curso')->primary();
            $tabla->string('nombre_curso');
        });
        Schema::create('examen', function (Blueprint $tabla): void {
            $tabla->integer('id_examen')->primary();
            $tabla->string('nombre_examen')->nullable();
            $tabla->date('fecha')->nullable();
            $tabla->string('hora_inicio')->nullable();
            $tabla->integer('duracion')->nullable();
            $tabla->integer('creador');
            $tabla->integer('tipo_examen')->nullable();
        });
        Schema::create('examen_curso', function (Blueprint $tabla): void {
            $tabla->integer('id_examen');
            $tabla->integer('id_curso');
            $tabla->primary(['id_examen', 'id_curso']);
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
        Schema::create('material', function (Blueprint $tabla): void {
            $tabla->integer('id_material')->primary();
            $tabla->string('descripcion')->nullable();
        });
        Schema::create('examen_material_permitido', function (Blueprint $tabla): void {
            $tabla->integer('id_examen');
            $tabla->integer('id_material_permitido');
            $tabla->primary(['id_examen', 'id_material_permitido']);
        });
        Schema::create('norma', function (Blueprint $tabla): void {
            $tabla->integer('id_norma')->primary();
            $tabla->string('detalle_norma')->nullable();
        });
        Schema::create('examen_norma', function (Blueprint $tabla): void {
            $tabla->integer('id_examen');
            $tabla->integer('id_norma');
            $tabla->primary(['id_examen', 'id_norma']);
        });
        Schema::create('material_personalizado', function (Blueprint $tabla): void {
            $tabla->integer('id_examen');
            $tabla->integer('numero_material')->nullable();
            $tabla->string('descripcion_material')->nullable();
        });
        Schema::create('norma_personalizada', function (Blueprint $tabla): void {
            $tabla->integer('id_examen');
            $tabla->integer('numero_norma')->nullable();
            $tabla->string('descripcion_norma')->nullable();
        });
        Schema::create('usuario', function (Blueprint $tabla): void {
            $tabla->integer('id_usuario')->primary();
            $tabla->string('nombre_usuario')->nullable();
            $tabla->string('apellido')->nullable();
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
            $tabla->string('estado')->nullable();
            $tabla->string('motivo')->nullable();
            $tabla->integer('id_configuracion_examen')->nullable();
        });
        Schema::create('estudiante_examen_ambiente', function (Blueprint $tabla): void {
            $tabla->integer('id_ee');
            $tabla->integer('id_ambiente');
        });
        Schema::create('configuracion_examen_docente', function (Blueprint $tabla): void {
            $tabla->integer('id_configuracion_examen')->primary();
            $tabla->integer('id_examen');
            $tabla->integer('id_docente');
        });
        Schema::create('registro_asistencia', function (Blueprint $tabla): void {
            $tabla->integer('id_ingreso')->primary();
            $tabla->string('hora_ingreso')->nullable();
            $tabla->integer('id_examen');
            $tabla->string('id_estudiante');
            $tabla->integer('id_estudiante_examen')->nullable();
            $tabla->integer('id_registrador');
            $tabla->integer('id_ambiente')->nullable();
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
    }
}

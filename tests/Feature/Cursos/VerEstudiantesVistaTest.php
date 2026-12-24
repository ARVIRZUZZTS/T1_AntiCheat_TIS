<?php

namespace Tests\Feature\Cursos;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VerEstudiantesVistaTest extends TestCase
{
    use DatabaseTransactions;

    private const DOCENTE = 990201;

    private const ACTIVO = 990301;

    private const FINALIZADO = 990302;

    private const ARCHIVADO = 990303;

    private const ACTIVO_SIN_ESTUDIANTES = 990304;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('usuario')->insert([
            'id_usuario' => self::DOCENTE,
            'cod_sis' => 'DOC990201',
            'password' => 'x',
            'nombre_usuario' => 'Docente',
            'apellido' => 'Prueba',
        ]);
        DB::table('rol_usuario')->insert([
            'id_usuario' => self::DOCENTE,
            'id_rol' => DB::table('rol')->where('nombre_rol', 'docente')->value('id_rol'),
        ]);

        foreach ([
            self::ACTIVO => 'EnCurso',
            self::FINALIZADO => 'Finalizo',
            self::ARCHIVADO => 'Archivado',
            self::ACTIVO_SIN_ESTUDIANTES => 'EnCurso',
        ] as $id => $estado) {
            DB::table('curso')->insert([
                'id_curso' => $id,
                'nombre_curso' => $id === self::ACTIVO_SIN_ESTUDIANTES ? 'Curso Vacio' : 'Curso '.$estado,
                'sis_doc' => self::DOCENTE,
                'estado' => $estado,
                'fecha_creacion' => now()->toDateString(),
            ]);
        }

        // Todos menos "Curso Vacio" tienen un estudiante.
        DB::table('estudiante')->insert([
            'sis_estudiante' => '990299001', 'nombre_estudiante' => 'Ana', 'apellido_estudiante' => 'Prueba', 'carrera' => 'Sistemas',
        ]);
        foreach ([self::ACTIVO, self::FINALIZADO, self::ARCHIVADO] as $id) {
            DB::table('estudiante_curso')->insert(['sis_estudiante' => '990299001', 'id_curso' => $id]);
        }
    }

    public function test_ver_estudiantes_solo_ofrece_cursos_activos_con_estudiantes(): void
    {
        $respuesta = $this->actingAs(Usuario::findOrFail(self::DOCENTE))
            ->get(route('cursos.ver-estudiantes'))
            ->assertOk();

        $cursos = $respuesta->original->getData()['cursos'];

        $this->assertSame([self::ACTIVO], $cursos->pluck('id_curso')->all());
        $respuesta->assertSee('Curso EnCurso')->assertDontSee('Curso Finalizo')->assertDontSee('Curso Archivado')
            ->assertDontSee('Curso Vacio');
    }

    public function test_habilitar_estudiantes_tambien_ofrece_solo_cursos_activos_con_estudiantes(): void
    {
        $cursos = $this->actingAs(Usuario::findOrFail(self::DOCENTE))
            ->get(route('cursos.habilitar-estudiantes'))
            ->assertOk()
            ->original->getData()['cursos'];

        $this->assertSame([self::ACTIVO], $cursos->pluck('id_curso')->all());
    }

    public function test_sin_cursos_con_estudiantes_muestra_el_aviso(): void
    {
        DB::table('estudiante_curso')->where('id_curso', self::ACTIVO)->delete();

        $this->actingAs(Usuario::findOrFail(self::DOCENTE))
            ->get(route('cursos.ver-estudiantes'))
            ->assertOk()
            ->assertSee('No tienes cursos activos con estudiantes.');
    }

    public function test_ver_estudiantes_ignora_curso_finalizado_por_query(): void
    {
        $respuesta = $this->actingAs(Usuario::findOrFail(self::DOCENTE))
            ->get(route('cursos.ver-estudiantes', ['curso' => self::FINALIZADO]))
            ->assertOk()
            ->assertDontSee('Curso Finalizo');

        $this->assertNull($respuesta->original->getData()['cursoSeleccionado']);
    }
}

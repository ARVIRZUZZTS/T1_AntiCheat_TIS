<?php

/**
 * @file    RegistrarExamenTest.php
 *
 * @author  Alex Candia <alex.leonar.candia@gmail.com>
 *
 * @created 2026-10-10
 *
 * @updated 2026-10-10
 * @updated 2026-10-24
 * @updated 2026-10-25
 * @updated 2026-11-04
 *
 * @description
 * Pruebas de integración del alta de examen del formulario de crear examen
 * (POST /cursos/{curso}/examenes), contra el esquema real de desarrollo.
 *
 * El esquema de estas tablas viene de una migración con SQL crudo
 * (database/migrations/2026_09_27_000001_migracion_servidor_oficial.php),
 * por eso se usa DatabaseTransactions en vez de RefreshDatabase: cada test
 * crea sus propios datos con IDs dedicados (rango 900300+) y se revierten al
 * terminar, sin tocar los datos reales.
 *
 * Cubre dos cosas: que el examen y todo lo elegido se escriban de verdad
 * (incluidas `material_personalizado` y `norma_personalizada`, que el modal
 * daba por sentadas), y que las validaciones de fecha, hora y duración
 * devuelvan un mensaje claro.
 *
 * @see  App\Http\Controllers\ExamenController
 * @see  App\Http\Requests\StoreExamenRequest
 * @see  App\Services\Examen\RegistrarExamenService
 *
 * @changelog
 * - 2026-10-24  [Valery D. Ortuno P]  test: las pruebas inician sesión con el
 *   docente del curso (rol docente) y el alta redirige a los exámenes del
 *   curso (`examenes.curso`) en vez del detalle de la materia.
 * - 2026-10-24  [Valery D. Ortuno P]  test: mensajes sin acentos, hora en
 *   punto válida y bloqueo de cursos
 *   finalizados.
 * - 2026-10-25  [Alex Candia]  test: el alta vuelve a la página única de
 *   Exámenes con la materia elegida.
 * - 2026-10-25  [Valery D. Ortuno P]  test: alta en un curso con varios
 *   estudiantes (cada inscripción con su propio id); antes ninguna prueba
 *   cubría un curso con estudiantes y el bug de los ids repetidos pasaba.
 * - 2026-11-04  [Valery D. Ortuno P]  test: no se aceptan fechas ni horas
 *   pasadas (con la hora congelada en Bolivia) y la ventana horaria es
 *   06:00-22:00. La fecha de los datos válidos es relativa a hoy (la fija
 *   15/12/2026 iba a quedar en el pasado) y el cruce de medianoche empieza
 *   21:30, dentro de la ventana (23:30 ya estaba fuera).
 */

namespace Tests\Feature\Examenes;

use App\Models\Examen;
use App\Models\Rol;
use App\Models\Usuario;
use App\Services\Examen\EliminarExamenCursoService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RegistrarExamenTest extends TestCase
{
    use DatabaseTransactions;

    private const ID_DOCENTE = 900301;

    private const ID_OTRO_DOCENTE = 900302;

    private const ID_CURSO = 900301;

    private const ID_OTRO_CURSO = 900302;

    private const ID_SEGUNDO_CURSO = 900303;

    private const ID_AMBIENTE = 900301;

    private const ID_OTRO_AMBIENTE = 900302;

    private const ID_EXAMEN_EXISTENTE = 900390;

    private const ID_MATERIAL = 900301;

    private const ID_NORMA = 900301;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('usuario')->insert([
            'id_usuario' => self::ID_DOCENTE,
            'cod_sis' => 'DOC900301',
            'password' => 'x',
            'nombre_usuario' => 'Docente',
            'apellido' => 'De Prueba Alta',
        ]);
        DB::table('usuario')->insert([
            'id_usuario' => self::ID_OTRO_DOCENTE,
            'cod_sis' => 'DOC900302',
            'password' => 'x',
            'nombre_usuario' => 'Otro docente',
            'apellido' => 'De Prueba Alta',
        ]);

        DB::table('curso')->insert([
            'id_curso' => self::ID_CURSO,
            'nombre_curso' => 'Curso de Alta',
            'sis_doc' => self::ID_DOCENTE,
            'fecha_creacion' => now()->toDateString(),
            'estado' => 'EnCurso',
        ]);
        DB::table('curso')->insert([
            'id_curso' => self::ID_OTRO_CURSO,
            'nombre_curso' => 'Otro curso de Alta',
            'sis_doc' => self::ID_OTRO_DOCENTE,
            'fecha_creacion' => now()->toDateString(),
            'estado' => 'EnCurso',
        ]);
        DB::table('curso')->insert([
            'id_curso' => self::ID_SEGUNDO_CURSO,
            'nombre_curso' => 'Segundo curso de Alta',
            'sis_doc' => self::ID_DOCENTE,
            'fecha_creacion' => now()->toDateString(),
            'estado' => 'EnCurso',
        ]);

        DB::table('ambiente')->insert([
            'id_ambiente' => self::ID_AMBIENTE,
            'nombre_ambiente' => 'Aula 900301',
        ]);
        DB::table('ambiente')->insert([
            'id_ambiente' => self::ID_OTRO_AMBIENTE,
            'nombre_ambiente' => 'Aula 900302',
        ]);

        DB::table('material')->insert([
            'id_material' => self::ID_MATERIAL,
            'descripcion' => 'Tabla periódica',
        ]);

        DB::table('norma')->insert([
            'id_norma' => self::ID_NORMA,
            'detalle_norma' => 'No usar celular',
        ]);

        // El alta es solo para docentes y solo en sus propios cursos.
        DB::table('rol_usuario')->insert([
            'id_usuario' => self::ID_DOCENTE,
            'id_rol' => DB::table('rol')->where('nombre_rol', Rol::NOMBRE_DOCENTE)->value('id_rol'),
        ]);

        $this->actingAs(Usuario::findOrFail(self::ID_DOCENTE));
    }

    /**
     * El alta escribe el examen, las relaciones del catálogo y lo escrito a mano.
     */
    public function test_crea_el_examen_con_todo_lo_elegido(): void
    {
        $this->post(route('cursos.examenes.store', self::ID_CURSO), $this->datosValidos([
            'materiales_personalizados' => "Calculadora simple\nFormulario de fórmulas",
            'normas_personalizadas' => 'No usar celular',
        ]))->assertRedirect(route('examenes', ['curso' => self::ID_CURSO]));

        $examen = Examen::query()->where('creador', self::ID_DOCENTE)->firstOrFail();

        $this->assertSame(now()->addMonth()->format('Y-m-d'), $examen->fecha);
        $this->assertSame('08:30:00', $examen->hora_inicio);
        $this->assertSame(90, (int) $examen->duracion);
        $this->assertSame($this->idTipoExamenPrimerParcial(), (int) $examen->tipo_examen);
        // La hora de fin se deriva: 08:30 más 90 minutos.
        $this->assertSame('10:00:00', $examen->hora_fin);
        $this->assertSame($examen->id_examen, $this->ultimoIdExamen());

        $this->assertDatabaseHas('examen_curso', [
            'id_examen' => $examen->id_examen,
            'id_curso' => self::ID_CURSO,
        ]);
        $this->assertDatabaseHas('examen_ambiente', [
            'id_examen' => $examen->id_examen,
            'id_ambiente' => self::ID_AMBIENTE,
        ]);
        $this->assertDatabaseHas('examen_norma', [
            'id_examen' => $examen->id_examen,
            'id_norma' => self::ID_NORMA,
        ]);
        $this->assertDatabaseHas('examen_material_permitido', [
            'id_examen' => $examen->id_examen,
            'id_material_permitido' => self::ID_MATERIAL,
        ]);

        // Lo personalizado se guarda en sus propias tablas, una fila por renglón.
        $materiales = DB::table('material_personalizado')
            ->where('id_examen', $examen->id_examen)
            ->orderBy('numero_material')
            ->get();
        $this->assertCount(2, $materiales);
        $this->assertSame('Calculadora simple', $materiales[0]->descripcion_material);
        $this->assertSame('Formulario de fórmulas', $materiales[1]->descripcion_material);

        $normas = DB::table('norma_personalizada')
            ->where('id_examen', $examen->id_examen)
            ->orderBy('numero_norma')
            ->get();
        $this->assertCount(1, $normas);
        $this->assertSame('No usar celular', $normas[0]->descripcion_norma);
    }

    /**
     * Un examen que cruza la medianoche termina al día siguiente, no el mismo.
     */
    public function test_la_hora_de_fin_cruza_la_medianoche(): void
    {
        $this->post(route('cursos.examenes.store', self::ID_CURSO), $this->datosValidos([
            'hora_inicio' => '21:30',
            'duracion' => 180,
        ]))->assertRedirect(route('examenes', ['curso' => self::ID_CURSO]));

        $examen = Examen::query()->where('creador', self::ID_DOCENTE)->firstOrFail();

        $this->assertSame('00:30:00', $examen->hora_fin);
    }

    /** Al menos un ambiente es obligatorio para poder monitorear el examen. */
    public function test_exige_al_menos_un_ambiente(): void
    {
        $this->post(route('cursos.examenes.store', self::ID_CURSO), $this->datosValidos([
            'ambientes' => [],
        ]))->assertSessionHasErrors(['ambientes' => 'Seleccione al menos un ambiente.']);
    }

    /** Una fecha que no existe da el mensaje de fecha inválida. */
    public function test_rechaza_una_fecha_que_no_existe(): void
    {
        $this->post(route('cursos.examenes.store', self::ID_CURSO), $this->datosValidos([
            'fecha' => '31/02/2026',
        ]))->assertSessionHasErrors(['fecha' => 'Ingrese una fecha valida.']);
    }

    /** Un año fuera de 19xx/20xx tiene su propio mensaje. */
    public function test_rechaza_un_anio_fuera_de_rango(): void
    {
        $this->post(route('cursos.examenes.store', self::ID_CURSO), $this->datosValidos([
            'fecha' => '10/12/1826',
        ]))->assertSessionHasErrors(['fecha' => 'Ingrese un año valido.']);
    }

    /** Solo puede existir un examen final por curso. */
    public function test_solo_permite_un_examen_final_por_curso(): void
    {
        $this->travelTo(now()->setTime(10, 0));

        $datos = $this->datosValidos([
            'tipo_examen' => 'examen final',
            'fecha' => now()->addWeek()->format('d/m/Y'),
        ]);

        $this->post(route('cursos.examenes.store', self::ID_CURSO), $datos)
            ->assertSessionHasNoErrors();

        $this->post(route('cursos.examenes.store', self::ID_CURSO), $datos)
            ->assertSessionHasErrors(['tipo_examen' => 'Ya existe un examen final para este curso.']);
    }

    /** Solo puede existir una segunda instancia por curso. */
    public function test_solo_permite_una_segunda_instancia_por_curso(): void
    {
        $this->travelTo(now()->setTime(10, 0));

        $datos = $this->datosValidos([
            'tipo_examen' => 'segunda instancia',
            'fecha' => now()->addWeek()->format('d/m/Y'),
        ]);

        $this->post(route('cursos.examenes.store', self::ID_CURSO), $datos)
            ->assertSessionHasNoErrors();

        $this->post(route('cursos.examenes.store', self::ID_CURSO), $datos)
            ->assertSessionHasErrors(['tipo_examen' => 'Ya existe una segunda instancia para este curso.']);
    }

    /** Una hora fuera de 00:00-23:59 da el mensaje de hora inválida. */
    public function test_rechaza_una_hora_invalida(): void
    {
        $this->post(route('cursos.examenes.store', self::ID_CURSO), $this->datosValidos([
            'hora_inicio' => '25:78',
        ]))->assertSessionHasErrors(['hora_inicio' => 'Ingrese una hora valida.']);
    }

    /** La duración no puede superar el tope del servicio. */
    public function test_rechaza_una_duracion_mayor_al_tope(): void
    {
        $this->post(route('cursos.examenes.store', self::ID_CURSO), $this->datosValidos([
            'duracion' => 301,
        ]))->assertSessionHasErrors(['duracion' => 'La duracion no debe superar los 300 minutos.']);
    }

    /** Una hora en punto es válida (antes el campo la volvía 08:01). */
    public function test_acepta_una_hora_en_punto(): void
    {
        $this->post(route('cursos.examenes.store', self::ID_CURSO), $this->datosValidos([
            'hora_inicio' => '08:00',
        ]))->assertSessionHasNoErrors();
    }

    /** Una fecha anterior a hoy (en Bolivia) no es válida. */
    public function test_rechaza_una_fecha_pasada(): void
    {
        $this->travelTo(Carbon::parse('2026-11-04 10:00', 'America/La_Paz'));

        $this->post(route('cursos.examenes.store', self::ID_CURSO), $this->datosValidos([
            'fecha' => '03/11/2026',
        ]))->assertSessionHasErrors(['fecha' => 'Ingrese una fecha valida.']);
    }

    /** Hoy, una hora que ya pasó (o la actual) no es válida. */
    public function test_rechaza_una_hora_pasada_de_hoy(): void
    {
        $this->travelTo(Carbon::parse('2026-11-04 10:00', 'America/La_Paz'));

        foreach (['09:59', '10:00'] as $hora) {
            $this->post(route('cursos.examenes.store', self::ID_CURSO), $this->datosValidos([
                'fecha' => '04/11/2026',
                'hora_inicio' => $hora,
            ]))->assertSessionHasErrors(['hora_inicio' => 'Ingrese una hora valida.']);
        }
    }

    /** Hoy, una hora que todavía no llegó es válida. */
    public function test_acepta_hoy_con_una_hora_futura(): void
    {
        $this->travelTo(Carbon::parse('2026-11-04 10:00', 'America/La_Paz'));

        $this->post(route('cursos.examenes.store', self::ID_CURSO), $this->datosValidos([
            'fecha' => '04/11/2026',
            'hora_inicio' => '10:01',
        ]))->assertSessionHasNoErrors();
    }

    /** Acepta la hora futura de Bolivia aunque el proceso Laravel use UTC. */
    public function test_acepta_hora_futura_local_con_zona_horaria_de_servidor_utc(): void
    {
        config(['app.timezone' => 'UTC']);
        $this->travelTo(Carbon::parse('2026-11-04 20:35:00', 'UTC'));

        $this->post(route('cursos.examenes.store', self::ID_CURSO), $this->datosValidos([
            'fecha' => '04/11/2026',
            'hora_inicio' => '16:40',
        ]))->assertSessionHasNoErrors();
    }

    /** La ventana horaria es 06:00-22:00, con los dos extremos incluidos. */
    public function test_la_hora_de_inicio_va_de_las_6_a_las_22(): void
    {
        foreach (['06:00', '22:00'] as $hora) {
            $this->post(route('cursos.examenes.store', self::ID_CURSO), $this->datosValidos([
                'hora_inicio' => $hora,
            ]))->assertSessionHasNoErrors();
        }

        $this->post(route('cursos.examenes.store', self::ID_CURSO), $this->datosValidos([
            'hora_inicio' => '05:59',
        ]))->assertSessionHasErrors(['hora_inicio' => 'La hora de inicio no puede ser anterior a las 06:00.']);

        $this->post(route('cursos.examenes.store', self::ID_CURSO), $this->datosValidos([
            'hora_inicio' => '22:01',
        ]))->assertSessionHasErrors(['hora_inicio' => 'La hora de inicio no puede ser posterior a las 22:00.']);
    }

    /** Un ambiente no puede tener dos exámenes con ventanas horarias cruzadas. */
    public function test_rechaza_un_ambiente_ocupado_en_el_mismo_horario(): void
    {
        $fecha = now()->addMonth()->format('d/m/Y');
        $this->crearExamenProgramado(
            self::ID_EXAMEN_EXISTENTE,
            [self::ID_OTRO_CURSO],
            [self::ID_OTRO_AMBIENTE],
            self::ID_OTRO_DOCENTE,
            $fecha,
            '08:00',
            120,
        );

        $this->post(route('cursos.examenes.store', self::ID_CURSO), $this->datosValidos([
            'fecha' => $fecha,
            'hora_inicio' => '09:00',
            'ambientes' => [self::ID_OTRO_AMBIENTE],
        ]))->assertSessionHasErrors([
            'ambientes' => 'El ambiente Aula 900302 ya tiene un examen programado en ese horario.',
        ]);
    }

    /** Dos exámenes consecutivos pueden usar la misma aula sin solaparse. */
    public function test_permite_un_ambiente_cuando_el_examen_anterior_ya_termino(): void
    {
        $fecha = now()->addMonth()->format('d/m/Y');
        $this->crearExamenProgramado(
            self::ID_EXAMEN_EXISTENTE,
            [self::ID_OTRO_CURSO],
            [self::ID_OTRO_AMBIENTE],
            self::ID_OTRO_DOCENTE,
            $fecha,
            '08:00',
            120,
        );

        $this->post(route('cursos.examenes.store', self::ID_CURSO), $this->datosValidos([
            'fecha' => $fecha,
            'hora_inicio' => '10:00',
            'ambientes' => [self::ID_OTRO_AMBIENTE],
        ]))->assertRedirect(route('examenes', ['curso' => self::ID_CURSO]));
    }

    /** Un curso debe tener una unica actividad de examen por franja horaria. */
    public function test_rechaza_un_curso_con_otro_examen_en_el_mismo_horario(): void
    {
        $fecha = now()->addMonth()->format('d/m/Y');
        $this->crearExamenProgramado(
            self::ID_EXAMEN_EXISTENTE,
            [self::ID_CURSO],
            [self::ID_OTRO_AMBIENTE],
            self::ID_OTRO_DOCENTE,
            $fecha,
            '08:00',
            120,
        );

        $this->post(route('cursos.examenes.store', self::ID_CURSO), $this->datosValidos([
            'fecha' => $fecha,
            'hora_inicio' => '09:00',
        ]))->assertSessionHasErrors([
            'hora_inicio' => 'Este curso ya tiene un examen programado en ese horario.',
        ]);

        $this->get(route('examenes.crear', ['curso' => self::ID_CURSO]))
            ->assertSee('No se pudo crear el examen')
            ->assertSee('Este curso ya tiene un examen programado en ese horario.');
    }

    /** Un docente no puede programarse en dos cursos durante la misma franja. */
    public function test_rechaza_un_docente_con_otro_examen_en_el_mismo_horario(): void
    {
        $fecha = now()->addMonth()->format('d/m/Y');
        $this->crearExamenProgramado(
            self::ID_EXAMEN_EXISTENTE,
            [self::ID_OTRO_CURSO],
            [self::ID_OTRO_AMBIENTE],
            self::ID_DOCENTE,
            $fecha,
            '08:00',
            120,
        );

        $this->post(route('cursos.examenes.store', self::ID_CURSO), $this->datosValidos([
            'fecha' => $fecha,
            'hora_inicio' => '09:00',
        ]))->assertSessionHasErrors([
            'hora_inicio' => 'El docente ya tiene un examen programado en ese horario.',
        ]);
    }

    /**
     * Al eliminar el examen de todos sus cursos queda huerfano y ya no reserva
     * el ambiente, el curso ni la agenda del docente.
     */
    public function test_permite_reutilizar_el_horario_tras_eliminar_el_examen_de_todos_sus_cursos(): void
    {
        $fecha = now()->addMonth()->format('d/m/Y');
        $this->crearExamenProgramado(
            self::ID_EXAMEN_EXISTENTE,
            [self::ID_CURSO, self::ID_SEGUNDO_CURSO],
            [self::ID_AMBIENTE],
            self::ID_DOCENTE,
            $fecha,
            '08:00',
            120,
        );

        app(EliminarExamenCursoService::class)->ejecutarDeCursosPropios(
            Usuario::findOrFail(self::ID_DOCENTE),
            Examen::findOrFail(self::ID_EXAMEN_EXISTENTE),
        );

        $this->assertDatabaseMissing('examen_curso', [
            'id_examen' => self::ID_EXAMEN_EXISTENTE,
        ]);

        $this->post(route('cursos.examenes.store', self::ID_CURSO), $this->datosValidos([
            'fecha' => $fecha,
            'hora_inicio' => '08:00',
        ]))->assertSessionHasNoErrors();
    }

    /** El servidor rechaza ids de ambiente repetidos aunque el formulario los evite. */
    public function test_rechaza_ambientes_repetidos(): void
    {
        $this->post(route('cursos.examenes.store', self::ID_CURSO), $this->datosValidos([
            'ambientes' => [self::ID_AMBIENTE, self::ID_AMBIENTE],
        ]))->assertSessionHasErrors(['ambientes.0' => 'No repita ambientes.']);
    }

    /** En un curso finalizado no se crean exámenes, ni el formulario se abre. */
    public function test_no_crea_examenes_en_un_curso_finalizado(): void
    {
        DB::table('curso')->where('id_curso', self::ID_CURSO)->update(['estado' => 'Finalizo']);

        $this->get(route('examenes.curso.crear', self::ID_CURSO))->assertForbidden();
        $this->post(route('cursos.examenes.store', self::ID_CURSO), $this->datosValidos())
            ->assertSessionHasErrors(['general' => 'No se pueden crear examenes en un curso finalizado.']);
    }

    /**
     * Con varios estudiantes en el curso, cada uno queda inscrito con su propio
     * id. Antes todos recibían el mismo y el alta fallaba por clave duplicada.
     */
    public function test_inscribe_a_cada_estudiante_del_curso_con_su_propio_id(): void
    {
        foreach (['90030101', '90030102', '90030103'] as $sis) {
            DB::table('estudiante')->insert([
                'sis_estudiante' => $sis,
                'nombre_estudiante' => 'Estudiante',
                'apellido_estudiante' => 'De Prueba '.$sis,
                'carrera' => 'Sistemas',
            ]);
            DB::table('estudiante_curso')->insert([
                'sis_estudiante' => $sis,
                'id_curso' => self::ID_CURSO,
            ]);
        }

        $this->post(route('cursos.examenes.store', self::ID_CURSO), $this->datosValidos())
            ->assertRedirect(route('examenes', ['curso' => self::ID_CURSO]));

        $examen = Examen::query()->where('creador', self::ID_DOCENTE)->firstOrFail();
        $ids = DB::table('estudiante_examen')->where('id_examen', $examen->id_examen)->pluck('id_estudiante_examen');

        $this->assertCount(3, $ids);
        $this->assertCount(3, $ids->unique());
    }

    public function test_examen_de_mesa_no_hereda_estudiantes_del_curso(): void
    {
        DB::table('estudiante')->insert([
            'sis_estudiante' => '90030201',
            'nombre_estudiante' => 'Estudiante',
            'apellido_estudiante' => 'De Mesa',
            'carrera' => 'Sistemas',
        ]);
        DB::table('estudiante_curso')->insert([
            'sis_estudiante' => '90030201',
            'id_curso' => self::ID_CURSO,
        ]);

        $this->post(route('cursos.examenes.store', self::ID_CURSO), $this->datosValidos([
            'tipo_examen' => 'examen de mesa',
        ]))->assertRedirect(route('examenes', ['curso' => self::ID_CURSO]));

        $examen = Examen::query()->where('creador', self::ID_DOCENTE)->firstOrFail();

        $this->assertDatabaseMissing('estudiante_examen', [
            'id_examen' => $examen->id_examen,
        ]);
    }

    public function test_crea_un_solo_examen_para_varios_cursos(): void
    {
        $estudiantes = [
            self::ID_CURSO => '90030301',
            self::ID_SEGUNDO_CURSO => '90030302',
        ];

        foreach ($estudiantes as $idCurso => $sis) {
            DB::table('estudiante')->insert([
                'sis_estudiante' => $sis,
                'nombre_estudiante' => 'Estudiante',
                'apellido_estudiante' => 'De Prueba '.$sis,
                'carrera' => 'Sistemas',
            ]);
            DB::table('estudiante_curso')->insert([
                'sis_estudiante' => $sis,
                'id_curso' => $idCurso,
            ]);
        }

        $this->post(route('cursos.examenes.store', self::ID_CURSO), $this->datosValidos([
            'cursos' => [self::ID_CURSO, self::ID_SEGUNDO_CURSO],
        ]))->assertRedirect(route('examenes', ['curso' => self::ID_CURSO]));

        $examen = Examen::query()->where('creador', self::ID_DOCENTE)->firstOrFail();
        $cursos = DB::table('examen_curso')
            ->where('id_examen', $examen->id_examen)
            ->orderBy('id_curso')
            ->pluck('id_curso')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();

        $this->assertSame([self::ID_CURSO, self::ID_SEGUNDO_CURSO], $cursos);
        $this->assertSame(1, DB::table('examen')->where('id_examen', $examen->id_examen)->count());

        foreach ($estudiantes as $idCurso => $sis) {
            $this->assertDatabaseHas('estudiante_examen', [
                'id_examen' => $examen->id_examen,
                'id_curso' => $idCurso,
                'sis_estudiante' => $sis,
            ]);
        }
    }

    public function test_rechaza_cursos_que_el_docente_no_puede_gestionar(): void
    {
        $this->post(route('cursos.examenes.store', self::ID_CURSO), $this->datosValidos([
            'cursos' => [self::ID_CURSO, self::ID_OTRO_CURSO],
        ]))->assertForbidden();

        $this->assertDatabaseMissing('examen_curso', ['id_curso' => self::ID_OTRO_CURSO]);
    }

    public function test_rechaza_un_curso_inexistente_en_la_lista(): void
    {
        $this->post(route('cursos.examenes.store', self::ID_CURSO), $this->datosValidos([
            'cursos' => [999999],
        ]))->assertSessionHasErrors('cursos.0');
    }

    /**
     * @param  array<string, mixed>  $sobrescribir
     * @return array<string, mixed>
     */
    private function datosValidos(array $sobrescribir = []): array
    {
        return array_merge([
            'tipo_examen' => 'examen primer parcial',
            // Siempre en el futuro, para que la prueba no venza con el tiempo.
            'fecha' => now()->addMonth()->format('d/m/Y'),
            'hora_inicio' => '08:30',
            'duracion' => 90,
            'ambientes' => [self::ID_AMBIENTE],
            'materiales' => [self::ID_MATERIAL],
            'normas' => [self::ID_NORMA],
        ], $sobrescribir);
    }

    /**
     * @param  list<int>  $cursos
     * @param  list<int>  $ambientes
     */
    private function crearExamenProgramado(
        int $id,
        array $cursos,
        array $ambientes,
        int $creador,
        string $fecha,
        string $horaInicio,
        int $duracion,
    ): void {
        $examen = new Examen;
        $examen->id_examen = $id;
        $examen->fecha = Carbon::createFromFormat('d/m/Y', $fecha)->format('Y-m-d');
        $examen->hora_inicio = $horaInicio.':00';
        $examen->duracion = $duracion;
        $examen->creador = $creador;
        $examen->tipo_examen = $this->idTipoExamenPrimerParcial();
        $examen->save();
        $examen->cursos()->attach($cursos);
        $examen->ambientes()->attach($ambientes);
    }

    /** Id del examen insertado en este test, leído del pivote del curso. */
    private function ultimoIdExamen(): int
    {
        return (int) DB::table('examen_curso')
            ->where('id_curso', self::ID_CURSO)
            ->value('id_examen');
    }

    /**
     * Id del catálogo que el servicio resuelve por nombre: no se crea uno propio
     * para no duplicar una fila que ya existe en la base real.
     */
    private function idTipoExamenPrimerParcial(): int
    {
        return (int) DB::table('tipo_examen')
            ->where('nombre_tipo_examen', 'examen primer parcial')
            ->value('id_tipo_examen');
    }
}

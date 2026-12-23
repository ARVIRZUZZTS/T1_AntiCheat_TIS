<?php

/**
 * @file    MonitorEnVivoTest.php
 *
 * @author  David E. Chavez T. <virzuzz12345@gmail.com>
 *
 * @created 2026-10-10
 *
 * @updated 2026-10-10
 * @updated 2026-10-25
 * @updated 2026-11-07
 * @updated 2026-12-23
 *
 * @description
 * Pruebas de integración del monitor en vivo (issue de ingreso con Livewire):
 * que los eventos de los modales lleguen al componente y que cada acción
 * escriba de verdad en la base.
 *
 * El componente sigue el examen más reciente (mismo criterio que
 * `MonitorEnVivo::mount()`), así que cada test se cuelga del examen vigente con
 * un estudiante propio de SIS dedicado y `DatabaseTransactions` revierte todo al
 * terminar. No se crea un examen: el esquema de la base ya diverge de las
 * migraciones (le falta `examen.hora_fin`), y un examen nuevo fallaría por esa
 * razón ajena a este flujo.
 *
 * @see  App\Livewire\Monitoreo\MonitorEnVivo
 * @see  App\Services\Asistencia\RegistroIngresoService
 * @see  App\Services\Monitoreo\GenerarReporteAsistenciaService
 *
 * @changelog
 * - 2026-10-10  [David E. Chavez T.]  test: creación inicial. Cubre confirmar
 *   ingreso (persiste `registro_asistencia` y marca `presente`), rechazar y
 *   permitir (cambian la habilitación), registrar tramposo (crea la incidencia)
 *   y un motivo inválido (no escribe y avisa).
 * - 2026-10-25  [Valery D. Ortuno P]  test: el registro pasa por
 *   RegistrarIncidenciaService (HU 5): motivos según la vista, modal de
 *   confirmación y alta de un estudiante no verificado; sin sesión
 *   el registrador es el creador del examen.
 * - 2026-11-07  [Valery D. Ortuno P]  test: los registros mandan `motivos`
 *   (lista) y los motivos se guardan en `central_riesgo_motivo`; el SIS del
 *   no inscrito tiene 9 dígitos.
 * - 2026-12-23  [OchoaCesar]  test: tiempo efectivo. Iniciar el examen en su
 *   ventana guarda `iniciado_en`, el segundo clic no lo pisa y la vista
 *   cambia del botón al cronómetro; el contador suma el ingreso reciente
 *   sobre el total de inscritos. Ojo: al volver la BD de tests hay que
 *   correr `php artisan migrate` (columna nueva en `examen`).
 */

namespace Tests\Feature\Monitoreo;

use App\Enums\EstadoEstudianteExamen;
use App\Enums\Motivo;
use App\Enums\TipoInfraccion;
use App\Livewire\Monitoreo\MonitorEnVivo;
use App\Models\CentralRiesgo;
use App\Models\Estudiante;
use App\Models\EstudianteExamen;
use App\Models\Examen;
use App\Models\RegistroAsistencia;
use App\Services\Asistencia\RegistroIngresoService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class MonitorEnVivoTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * SIS e id de inscripción dedicados para no chocar con los datos sembrados.
     */
    private const SIS = '90019999';

    private const ID_ESTUDIANTE_EXAMEN = 90019999;

    private int $idExamen;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('central_riesgo_evidencia')) {
            (require database_path('migrations/2026_12_23_000001_agregar_evidencia_a_incidencias.php'))->up();
        }

        $examen = Examen::query()
            ->orderByDesc('fecha')
            ->orderByDesc('id_examen')
            ->first();

        if ($examen === null) {
            $this->markTestSkipped('No hay ningún examen registrado para probar el monitor.');
        }

        $this->idExamen = (int) $examen->id_examen;

        Estudiante::create([
            'sis_estudiante' => self::SIS,
            'nombre_estudiante' => 'Monitor',
            'apellido_estudiante' => 'Prueba',
            'carrera' => 'Sistemas',
        ]);

        EstudianteExamen::create([
            'id_estudiante_examen' => self::ID_ESTUDIANTE_EXAMEN,
            'sis_estudiante' => self::SIS,
            'id_examen' => $this->idExamen,
            'estado' => EstadoEstudianteExamen::Habilitado->value,
            'motivo' => null,
        ]);
    }

    /**
     * Deja el reloj en su valor real: el test de ventana fija la hora con
     * `Carbon::setTestNow()` y no debe filtrarse a los demás tests.
     */
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_confirmar_ingreso_persiste_la_asistencia_y_marca_presente(): void
    {
        $componente = Livewire::test(MonitorEnVivo::class)
            ->call('confirmarIngreso', self::SIS)
            ->assertSet('mensajeError', '')
            ->assertSet('mensajeExito', 'Ingreso registrado correctamente.');

        $this->assertDatabaseHas('registro_asistencia', [
            'id_examen' => $this->idExamen,
            'id_estudiante' => self::SIS,
            // Sin sesión, el registrador es el creador del examen.
            'id_registrador' => Examen::query()->findOrFail($this->idExamen)->creador,
        ]);

        $registro = RegistroAsistencia::query()
            ->where('id_estudiante', self::SIS)
            ->where('id_examen', $this->idExamen)
            ->first();

        $this->assertNotNull($registro, 'El ingreso debió quedar persistido.');
        $this->assertNotNull($registro->hora_ingreso, 'El ingreso debe guardar la hora real.');

        $fila = collect($componente->instance()->informe()['estudiantes'])->firstWhere('sis', self::SIS);

        $this->assertSame('presente', $fila['estado_asistencia'], 'Tras ingresar, el reporte lo marca presente.');
    }

    public function test_confirmar_ingreso_guarda_el_aula_seleccionada(): void
    {
        $ambiente = Examen::query()
            ->findOrFail($this->idExamen)
            ->ambientes()
            ->first();

        if ($ambiente === null) {
            $this->markTestSkipped('El examen de prueba no tiene ambientes.');
        }

        Livewire::test(MonitorEnVivo::class)
            ->call('confirmarIngreso', self::SIS, null, $ambiente->id_ambiente)
            ->assertSet('mensajeError', '');

        $this->assertDatabaseHas('registro_asistencia', [
            'id_examen' => $this->idExamen,
            'id_estudiante' => self::SIS,
            'id_ambiente' => $ambiente->id_ambiente,
        ]);
    }

    public function test_rechazar_y_permitir_cambian_la_habilitacion(): void
    {
        Livewire::test(MonitorEnVivo::class)
            ->call('rechazarIngreso', self::SIS)
            ->assertSet('mensajeError', '');

        $this->assertDatabaseHas('estudiante_examen', [
            'sis_estudiante' => self::SIS,
            'id_examen' => $this->idExamen,
            'estado' => EstadoEstudianteExamen::Deshabilitado->value,
            'motivo' => RegistroIngresoService::MOTIVO_RECHAZO,
        ]);

        Livewire::test(MonitorEnVivo::class)
            ->call('permitirIngreso', self::SIS)
            ->assertSet('mensajeError', '');

        $this->assertDatabaseHas('estudiante_examen', [
            'sis_estudiante' => self::SIS,
            'id_examen' => $this->idExamen,
            'estado' => EstadoEstudianteExamen::Habilitado->value,
        ]);
    }

    public function test_registrar_tramposo_crea_la_incidencia_y_muestra_la_confirmacion(): void
    {
        $componente = Livewire::test(MonitorEnVivo::class)
            ->call('cambiarVista', 'monitor')
            ->call('registrarTramposo', self::SIS, [Motivo::CopiaOIntercambioDeRespuestas->value], 'Visto copiando.')
            ->assertSet('mensajeError', '');

        $this->assertDatabaseHas('central_riesgo', [
            'sis_estudiante' => self::SIS,
            'id_examen' => $this->idExamen,
            'tipo_infraccion' => TipoInfraccion::Tramposo->value,
        ]);
        $this->assertDatabaseHas('central_riesgo_motivo', [
            'id_registro' => CentralRiesgo::query()->where('id_examen', $this->idExamen)->max('id_registro'),
            'motivo' => Motivo::CopiaOIntercambioDeRespuestas->value,
        ]);

        $componente->assertSet('incidenciaRegistrada', true);
        $componente->assertSee('Estudiante agregado a la central de riesgos');
    }

    public function test_motivo_invalido_no_registra_incidencia(): void
    {
        $antes = CentralRiesgo::query()->where('id_examen', $this->idExamen)->count();

        Livewire::test(MonitorEnVivo::class)
            ->call('registrarTramposo', self::SIS, ['motivo-que-no-existe'])
            ->assertSet('mensajeError', 'Seleccione motivos de la lista.')
            ->assertSet('incidenciaRegistrada', false);

        $this->assertSame(
            $antes,
            CentralRiesgo::query()->where('id_examen', $this->idExamen)->count(),
            'Con un motivo inválido no se debe escribir ninguna incidencia.',
        );
    }

    public function test_registrar_tramposo_guarda_la_imagen_en_la_base_de_datos(): void
    {
        $componente = Livewire::test(MonitorEnVivo::class)
            ->set('evidenciaIncidencia', UploadedFile::fake()->image('evidencia.png', 8, 8))
            ->call('cambiarVista', 'monitor')
            ->call('registrarTramposo', self::SIS, [Motivo::CopiaOIntercambioDeRespuestas->value], 'Evidencia adjunta.')
            ->assertSet('mensajeError', '')
            ->assertSet('evidenciaIncidencia', null);

        $incidencia = CentralRiesgo::query()->where('id_examen', $this->idExamen)->latest('id_registro')->firstOrFail();
        $evidencia = DB::table('central_riesgo_evidencia')->where('id_registro', $incidencia->id_registro)->first();

        $this->assertNotNull($evidencia);
        $this->assertSame('image/png', $evidencia->mime_type);
        $this->assertNotSame('', (string) $evidencia->contenido);
        $componente->assertSet('incidenciaRegistrada', true);
    }

    public function test_rechaza_un_archivo_que_no_es_imagen_y_no_registra_la_incidencia(): void
    {
        $antes = CentralRiesgo::query()->where('id_examen', $this->idExamen)->count();

        Livewire::test(MonitorEnVivo::class)
            ->set('evidenciaIncidencia', UploadedFile::fake()->createWithContent('evidencia.png', 'esto no es una imagen'))
            ->call('cambiarVista', 'monitor')
            ->call('registrarTramposo', self::SIS, [Motivo::CopiaOIntercambioDeRespuestas->value])
            ->assertSet('mensajeError', 'La evidencia debe ser una imagen valida.')
            ->assertSet('incidenciaRegistrada', false);

        $this->assertSame($antes, CentralRiesgo::query()->where('id_examen', $this->idExamen)->count());
    }

    /** Los motivos dependen de la vista: uno del monitor no vale en el ingreso. */
    public function test_un_motivo_del_monitor_no_vale_en_el_ingreso(): void
    {
        Livewire::test(MonitorEnVivo::class)
            ->call('registrarTramposo', self::SIS, [Motivo::CopiaOIntercambioDeRespuestas->value])
            ->assertSet('mensajeError', 'Seleccione motivos de la lista.');
    }

    /** Un SIS que no está en la base se registra como estudiante no verificado. */
    public function test_registrar_no_inscrito_da_de_alta_un_estudiante_no_verificado(): void
    {
        Livewire::test(MonitorEnVivo::class)
            ->call('registrarNoInscrito', '900199991', [Motivo::IntentoDeIngresoNoAutorizado->value], null, 'Juan Carlos', 'Perez Rojas')
            ->assertSet('mensajeError', '');

        $this->assertDatabaseHas('estudiante', [
            'sis_estudiante' => '900199991',
            'nombre_estudiante' => 'Juan Carlos',
            'apellido_estudiante' => 'Perez Rojas',
            'verificado' => false,
        ]);
        $this->assertDatabaseHas('central_riesgo', [
            'sis_estudiante' => '900199991',
            'id_examen' => $this->idExamen,
        ]);
    }

    /** En modo ingreso la tabla está vacía hasta que se busque. */
    public function test_registro_de_ingresos_vacio_sin_busqueda(): void
    {
        $componente = Livewire::test(MonitorEnVivo::class);

        $this->assertSame(0, $componente->instance()->estudiantes()->total());
    }

    /** Con búsqueda, el registro de ingresos muestra resultados. */
    public function test_registro_de_ingresos_muestra_resultados_con_busqueda(): void
    {
        $componente = Livewire::test(MonitorEnVivo::class)
            ->set('busqueda', 'Monitor');

        $this->assertGreaterThan(0, $componente->instance()->estudiantes()->total());
    }

    /**
     * Iniciar el examen en su ventana guarda `iniciado_en` con el momento
     * del clic y la vista cambia del botón al cronómetro; repetir el clic
     * (u otro docente) no pisa el primer inicio.
     */
    public function test_iniciar_examen_persiste_el_inicio_y_es_idempotente(): void
    {
        $examen = Examen::query()->findOrFail($this->idExamen);
        $inicio = Carbon::parse($examen->fecha.' '.$examen->hora_inicio);

        // Reloj dentro de la ventana del examen sembrado: estadoAcceso()
        // da 'en_curso' sin importar la fecha programada.
        Carbon::setTestNow($inicio->copy()->addMinute());

        // Un inicio que haya quedado de una corrida anterior no debe
        // confundir el render inicial (la transacción revierte la base,
        // no un inicio ya commiteado).
        Examen::query()->whereKey($this->idExamen)->update(['iniciado_en' => null]);

        Livewire::test(MonitorEnVivo::class)
            ->assertSee('Iniciar examen')
            ->call('iniciarExamen')
            ->assertSet('mensajeError', '')
            ->assertSet('mensajeExito', 'Examen iniciado.')
            ->assertDontSee('Iniciar examen')
            ->assertSee('Tiempo efectivo');

        $iniciado = Examen::query()->findOrFail($this->idExamen)->iniciado_en;

        $this->assertNotNull($iniciado, 'El inicio efectivo debe quedar en la base.');
        $this->assertSame(
            Carbon::now()->toDateTimeString(),
            $iniciado->toDateTimeString(),
            'El inicio debe ser el momento del clic.',
        );

        // Si otro docente ya lo inició, el segundo clic no lo pisa.
        Examen::query()->whereKey($this->idExamen)->update(['iniciado_en' => $inicio]);

        Livewire::test(MonitorEnVivo::class)
            ->call('iniciarExamen')
            ->assertSet('mensajeError', '')
            ->assertSet('mensajeExito', 'Examen iniciado.');

        $this->assertSame(
            $inicio->toDateTimeString(),
            Examen::query()->findOrFail($this->idExamen)->iniciado_en->toDateTimeString(),
            'El segundo inicio no debe pisar el primero.',
        );
    }

    /** El contador del título suma el ingreso reciente sobre el total. */
    public function test_conteo_de_ingresados_sobre_el_total(): void
    {
        $antes = Livewire::test(MonitorEnVivo::class)
            ->instance()
            ->conteoIngresados();

        $componente = Livewire::test(MonitorEnVivo::class)
            ->call('confirmarIngreso', self::SIS)
            ->assertSet('mensajeError', '')
            ->assertSee('Ingresados');

        $despues = $componente->instance()->conteoIngresados();

        $this->assertSame(
            $antes['ingresados'] + 1,
            $despues['ingresados'],
            'El ingreso confirmado debe sumar al contador.',
        );
        $this->assertSame(
            $antes['total'],
            $despues['total'],
            'El total de inscritos no cambia con un ingreso.',
        );
    }
}

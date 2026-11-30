<?php

/**
 * @file    UsuariosPruebaSeeder.php
 *
 * @description
 * Cuentas y datos de prueba para Vista Auxiliar / Monitoreo. Idempotente por
 * correo/nombre y solo ejecutable con APP_ENV=local o testing.
 */

namespace Database\Seeders;

use App\Enums\CursoEstado;
use App\Enums\EstadoCuenta;
use App\Models\Curso;
use App\Models\Examen;
use App\Models\Rol;
use App\Models\Usuario;
use App\Services\Auxiliar\AccesoAuxiliarService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class UsuariosPruebaSeeder extends Seeder
{
    private const PASSWORD = 'Prueba1234!';

    private const CURSO = 'Curso Prueba Vista Auxiliar';

    private const EXAMEN = 'Examen Prueba Vista Auxiliar';

    private const EXAMEN_MULTI_AULA = 'Examen Prueba Multi Aula';

    private const CURSO_COMPARTIDO_B = 'Curso Prueba Compartido B';

    private const EXAMEN_COMPARTIDO = 'Examen Prueba Compartido';

    private const CURSO_NO_RELACIONADO = 'Curso Prueba No Relacionado';

    private const EXAMEN_NO_RELACIONADO = 'Examen Prueba No Relacionado';

    private int $siguienteId;

    public function run(): void
    {
        if (! in_array(app()->environment(), ['local', 'testing'], true)) {
            throw new RuntimeException('UsuariosPruebaSeeder solo se ejecuta con APP_ENV=local o testing.');
        }

        $this->siguienteId = ((int) Usuario::query()->max('id_usuario')) + 1;

        $idMain = $this->idPara('docente.main@umss.edu');
        $main = $this->usuario('docente.main@umss.edu', $idMain, array_merge(
            $this->valoresBase('Docente', 'Main', 'docente.main', 'DOCMAIN', EstadoCuenta::Habilitada),
            [
                'puede_crear_auxiliares' => true,
                'puede_asignar_auxiliares' => true,
                'id_docente_responsable' => $idMain,
            ]
        ), Rol::NOMBRE_DOCENTE);

        $idDos = $this->idPara('docente.dos@umss.edu');
        $dos = $this->usuario('docente.dos@umss.edu', $idDos, array_merge(
            $this->valoresBase('Docente', 'Dos', 'docente.dos', 'DOCDOS', EstadoCuenta::Habilitada),
            [
                'puede_crear_auxiliares' => false,
                'puede_asignar_auxiliares' => false,
            ]
        ), Rol::NOMBRE_DOCENTE);

        $this->usuario('docente.gmail@gmail.com', $this->idPara('docente.gmail@gmail.com'), $this->valoresBase(
            'Docente', 'Gmail', 'docente.gmail', 'DOCGMAIL', EstadoCuenta::Pendiente
        ), Rol::NOMBRE_DOCENTE);

        $this->usuario('docente.inst.pendiente@umss.edu', $this->idPara('docente.inst.pendiente@umss.edu'), $this->valoresBase(
            'Docente', 'Institucional', 'docente.inst.pendiente', 'DOCINSTPEND', EstadoCuenta::Pendiente
        ), Rol::NOMBRE_DOCENTE);

        $curso = $this->curso((int) $main->id_usuario);
        $examen = $this->examen((int) $main->id_usuario, (int) $curso->id_curso, self::EXAMEN);
        $examenMultiAula = $this->examenMultiAula((int) $main->id_usuario, (int) $curso->id_curso);

        foreach ([
            ['auxiliar.curso@umss.edu', 'Curso', 'aux.curso', 'AUXCURSO', true, true],
            ['auxiliar.ingreso@umss.edu', 'Ingreso', 'aux.ingreso', 'AUXINGRESO', true, false],
            ['auxiliar.monitor@umss.edu', 'Monitor', 'aux.monitor', 'AUXMONITOR', false, true],
        ] as [$correo, $apellido, $nombreUsuario, $codSis, $verIngreso, $verMonitor]) {
            $idAuxiliar = $this->idPara($correo);
            $auxiliar = $this->usuario($correo, $idAuxiliar, array_merge(
                $this->valoresBase('Auxiliar', $apellido, $nombreUsuario, $codSis, EstadoCuenta::Habilitada),
                [
                    'tipo_auxiliar' => 'UMSS',
                    'id_creador' => (int) $main->id_usuario,
                    'id_docente_responsable' => (int) $main->id_usuario,
                ]
            ), Rol::NOMBRE_AUXILIAR);

            $this->asignar($auxiliar, $curso, $examen, (int) $main->id_usuario, $verIngreso, $verMonitor);
            $this->asignarExamen($auxiliar, $examenMultiAula, (int) $main->id_usuario, $verIngreso, $verMonitor);
        }

        $this->estudiantesMultiAula($curso, $examenMultiAula);
        $this->escenarioExamenCompartido($main, $dos, $curso);
        $this->escenarioDocenteNoRelacionado();
        $this->escenarioPertenenciaAuxiliares($main, $dos, $curso);

        $this->command?->info('UsuariosPruebaSeeder listo. Contraseña: '.self::PASSWORD);
    }

    /** @return array<string, mixed> */
    private function valoresBase(string $nombre, string $apellido, string $nombreUsuario, string $codSis, EstadoCuenta $estado): array
    {
        return [
            'cod_sis' => $codSis,
            'password' => Hash::make(self::PASSWORD),
            'nombre_usuario' => $nombreUsuario,
            'apellido' => $apellido,
            'nombre' => $nombre,
            'fecha_creacion' => now(),
            'estado_cuenta' => $estado->value,
            'carnet' => null,
            'tipo_auxiliar' => null,
            'puede_crear_auxiliares' => false,
            'puede_asignar_auxiliares' => false,
            'id_docente_responsable' => null,
            'id_creador' => null,
            'es_protegido' => false,
        ];
    }

    private function idPara(string $correo): int
    {
        $id = Usuario::query()->where('correo', $correo)->value('id_usuario');

        return $id === null ? $this->siguienteId++ : (int) $id;
    }

    /** @param array<string, mixed> $valores */
    private function usuario(string $correo, int $id, array $valores, string $rol): Usuario
    {
        $usuario = Usuario::query()->updateOrCreate(
            ['correo' => $correo],
            array_merge(['id_usuario' => $id], $valores)
        );

        $this->asignarRol($usuario, $rol);

        return $usuario;
    }

    private function asignarRol(Usuario $usuario, string $nombreRol): void
    {
        $idRol = Rol::query()->where('nombre_rol', $nombreRol)->value('id_rol');
        if ($idRol === null) {
            throw new RuntimeException("Falta el rol {$nombreRol} en la tabla rol.");
        }

        DB::table('rol_usuario')->where('id_usuario', $usuario->id_usuario)->where('id_rol', '!=', $idRol)->delete();
        DB::table('rol_usuario')->insertOrIgnore(['id_usuario' => $usuario->id_usuario, 'id_rol' => $idRol]);
    }

    private function curso(int $idDocente): Curso
    {
        $id = (int) (Curso::query()->where('nombre_curso', self::CURSO)->where('sis_doc', $idDocente)->value('id_curso') ?? ((int) Curso::query()->max('id_curso')) + 1);

        return Curso::query()->updateOrCreate(
            ['nombre_curso' => self::CURSO, 'sis_doc' => $idDocente],
            ['id_curso' => $id, 'fecha_creacion' => now()->toDateString(), 'estado' => CursoEstado::EnCurso->value]
        );
    }

    private function examen(int $idDocente, int $idCurso, string $nombre): Examen
    {
        $idTipo = DB::table('tipo_examen')->orderBy('id_tipo_examen')->value('id_tipo_examen');
        if ($idTipo === null) {
            throw new RuntimeException('Falta un tipo_examen: no se puede crear el examen de prueba.');
        }

        $id = (int) (Examen::query()->where('nombre_examen', $nombre)->where('creador', $idDocente)->value('id_examen') ?? ((int) Examen::query()->max('id_examen')) + 1);
        $examen = Examen::query()->updateOrCreate(
            ['nombre_examen' => $nombre, 'creador' => $idDocente],
            ['id_examen' => $id, 'fecha' => now()->addDay()->toDateString(), 'hora_inicio' => '08:00:00', 'duracion' => 120, 'tipo_examen' => $idTipo]
        );

        DB::table('examen_curso')->insertOrIgnore(['id_examen' => $examen->id_examen, 'id_curso' => $idCurso]);

        return $examen;
    }

    private function examenMultiAula(int $idDocente, int $idCurso): Examen
    {
        $examen = $this->examen($idDocente, $idCurso, self::EXAMEN_MULTI_AULA);
        $ambientes = DB::table('ambiente')->orderBy('id_ambiente')->limit(3)->pluck('id_ambiente')->all();
        if (count($ambientes) < 2) {
            throw new RuntimeException('Se necesitan al menos 2 ambientes para el examen multi-aula.');
        }
        foreach ($ambientes as $idAmbiente) {
            DB::table('examen_ambiente')->insertOrIgnore(['id_examen' => $examen->id_examen, 'id_ambiente' => $idAmbiente]);
        }

        $idConfig = (int) (DB::table('configuracion_examen_docente')
            ->where('id_examen', $examen->id_examen)
            ->where('id_docente', $idDocente)
            ->value('id_configuracion_examen') ?? ((int) DB::table('configuracion_examen_docente')->max('id_configuracion_examen')) + 1);
        DB::table('configuracion_examen_docente')->insertOrIgnore([
            'id_configuracion_examen' => $idConfig,
            'id_examen' => $examen->id_examen,
            'id_docente' => $idDocente,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $examen;
    }

    private function asignar(Usuario $auxiliar, Curso $curso, Examen $examen, int $idDocente, bool $verIngreso, bool $verMonitor): void
    {
        DB::table('auxiliar_curso')->updateOrInsert(
            ['id_auxiliar' => $auxiliar->id_usuario, 'id_curso' => $curso->id_curso],
            ['estado' => AccesoAuxiliarService::ESTADO_ACTIVO]
        );
        $this->asignarExamen($auxiliar, $examen, $idDocente, $verIngreso, $verMonitor);
    }

    private function asignarExamen(Usuario $auxiliar, Examen $examen, int $idDocente, bool $verIngreso, bool $verMonitor): void
    {
        DB::table('auxiliar_examen')->updateOrInsert(
            ['id_auxiliar' => $auxiliar->id_usuario, 'id_examen' => $examen->id_examen],
            ['ver_ingreso' => $verIngreso, 'ver_monitor' => $verMonitor, 'asignado_por' => $idDocente, 'fecha_asignacion' => now()]
        );
    }

    private function estudiantesMultiAula(Curso $curso, Examen $examen): void
    {
        $idConfig = DB::table('configuracion_examen_docente')
            ->where('id_examen', $examen->id_examen)
            ->where('id_docente', $curso->sis_doc)
            ->value('id_configuracion_examen');

        foreach ([
            ['900000001', 'Alumno', 'Prueba Uno'],
            ['900000002', 'Alumno', 'Prueba Dos'],
        ] as [$sis, $nombre, $apellido]) {
            DB::table('estudiante')->updateOrInsert(
                ['sis_estudiante' => $sis],
                ['nombre_estudiante' => $nombre, 'apellido_estudiante' => $apellido, 'carrera' => 'Sistemas', 'verificado' => true]
            );
            DB::table('estudiante_curso')->insertOrIgnore(['sis_estudiante' => $sis, 'id_curso' => $curso->id_curso]);
            $idEE = (int) (DB::table('estudiante_examen')
                ->where('sis_estudiante', $sis)
                ->where('id_examen', $examen->id_examen)
                ->value('id_estudiante_examen') ?? ((int) DB::table('estudiante_examen')->max('id_estudiante_examen')) + 1);
            DB::table('estudiante_examen')->updateOrInsert(
                ['sis_estudiante' => $sis, 'id_examen' => $examen->id_examen],
                ['id_estudiante_examen' => $idEE, 'estado' => 'habilitado', 'motivo' => null, 'modificado_por' => null, 'fecha_modificacion' => null, 'id_configuracion_examen' => $idConfig, 'id_curso' => $curso->id_curso]
            );
        }
    }

    private function escenarioExamenCompartido(Usuario $main, Usuario $dos, Curso $cursoA): void
    {
        $cursoBId = (int) (Curso::query()->where('nombre_curso', self::CURSO_COMPARTIDO_B)->where('sis_doc', $dos->id_usuario)->value('id_curso') ?? ((int) Curso::query()->max('id_curso')) + 1);
        $cursoB = Curso::query()->updateOrCreate(
            ['nombre_curso' => self::CURSO_COMPARTIDO_B, 'sis_doc' => $dos->id_usuario],
            ['id_curso' => $cursoBId, 'fecha_creacion' => now()->toDateString(), 'estado' => CursoEstado::EnCurso->value]
        );

        $examen = $this->examen((int) $main->id_usuario, (int) $cursoA->id_curso, self::EXAMEN_COMPARTIDO);
        DB::table('examen_curso')->insertOrIgnore(['id_examen' => $examen->id_examen, 'id_curso' => $cursoB->id_curso]);

        $idConfigB = (int) (DB::table('configuracion_examen_docente')
            ->where('id_examen', $examen->id_examen)
            ->where('id_docente', $dos->id_usuario)
            ->value('id_configuracion_examen') ?? ((int) DB::table('configuracion_examen_docente')->max('id_configuracion_examen')) + 1);
        DB::table('configuracion_examen_docente')->insertOrIgnore([
            'id_configuracion_examen' => $idConfigB,
            'id_examen' => $examen->id_examen,
            'id_docente' => $dos->id_usuario,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sis = '900000099';
        DB::table('estudiante')->updateOrInsert(
            ['sis_estudiante' => $sis],
            ['nombre_estudiante' => 'Alumno', 'apellido_estudiante' => 'Compartido B', 'carrera' => 'Sistemas', 'verificado' => true]
        );
        DB::table('estudiante_curso')->insertOrIgnore(['sis_estudiante' => $sis, 'id_curso' => $cursoB->id_curso]);
        $idEE = (int) (DB::table('estudiante_examen')
            ->where('sis_estudiante', $sis)
            ->where('id_examen', $examen->id_examen)
            ->value('id_estudiante_examen') ?? ((int) DB::table('estudiante_examen')->max('id_estudiante_examen')) + 1);
        DB::table('estudiante_examen')->updateOrInsert(
            ['sis_estudiante' => $sis, 'id_examen' => $examen->id_examen],
            ['id_estudiante_examen' => $idEE, 'estado' => 'habilitado', 'motivo' => null, 'modificado_por' => null, 'fecha_modificacion' => null, 'id_configuracion_examen' => $idConfigB, 'id_curso' => $cursoB->id_curso]
        );

        $aux = Usuario::query()->where('correo', 'auxiliar.ingreso@umss.edu')->first();
        if ($aux) {
            $this->asignarExamen($aux, $examen, (int) $main->id_usuario, true, false);
        }
    }

    private function escenarioDocenteNoRelacionado(): void
    {
        $idC = $this->idPara('docente.c@umss.edu');
        $docC = $this->usuario('docente.c@umss.edu', $idC, $this->valoresBase(
            'Docente', 'C', 'docente.c', 'DOCC', EstadoCuenta::Habilitada
        ), Rol::NOMBRE_DOCENTE);

        $cursoId = (int) (Curso::query()->where('nombre_curso', self::CURSO_NO_RELACIONADO)->where('sis_doc', $docC->id_usuario)->value('id_curso') ?? ((int) Curso::query()->max('id_curso')) + 1);
        $cursoC = Curso::query()->updateOrCreate(
            ['nombre_curso' => self::CURSO_NO_RELACIONADO, 'sis_doc' => $docC->id_usuario],
            ['id_curso' => $cursoId, 'fecha_creacion' => now()->toDateString(), 'estado' => CursoEstado::EnCurso->value]
        );

        $this->examen((int) $docC->id_usuario, (int) $cursoC->id_curso, self::EXAMEN_NO_RELACIONADO);
    }

    private function escenarioPertenenciaAuxiliares(Usuario $main, Usuario $dos, Curso $cursoMain): void
    {
        $auxB = $this->usuario('auxiliar.docenteB@umss.edu', $this->idPara('auxiliar.docenteB@umss.edu'), array_merge(
            $this->valoresBase('Auxiliar', 'DocenteB', 'aux.docenteb', 'AUXDOCB', EstadoCuenta::Habilitada),
            ['tipo_auxiliar' => 'UMSS', 'id_creador' => (int) $dos->id_usuario, 'id_docente_responsable' => (int) $dos->id_usuario]
        ), Rol::NOMBRE_AUXILIAR);

        $coord = $this->usuario('auxiliar.coord@umss.edu', $this->idPara('auxiliar.coord@umss.edu'), array_merge(
            $this->valoresBase('Auxiliar', 'Coord', 'aux.coord', 'AUXCOORD', EstadoCuenta::Habilitada),
            ['tipo_auxiliar' => 'UMSS', 'id_creador' => (int) $main->id_usuario, 'id_docente_responsable' => (int) $main->id_usuario, 'puede_crear_auxiliares' => true, 'puede_asignar_auxiliares' => true]
        ), Rol::NOMBRE_AUXILIAR);
        DB::table('auxiliar_curso')->updateOrInsert(
            ['id_auxiliar' => $coord->id_usuario, 'id_curso' => $cursoMain->id_curso],
            ['estado' => AccesoAuxiliarService::ESTADO_ACTIVO]
        );

        $auxCoord = $this->usuario('auxiliar.coord.prop@umss.edu', $this->idPara('auxiliar.coord.prop@umss.edu'), array_merge(
            $this->valoresBase('Auxiliar', 'CoordProp', 'aux.coordprop', 'AUXCOORDP', EstadoCuenta::Habilitada),
            ['tipo_auxiliar' => 'UMSS', 'id_creador' => (int) $coord->id_usuario, 'id_docente_responsable' => (int) $main->id_usuario]
        ), Rol::NOMBRE_AUXILIAR);

        // Auxiliar de B participa en curso de B (para escenarios de pertenencia).
        $cursoB = Curso::query()->where('nombre_curso', self::CURSO_COMPARTIDO_B)->where('sis_doc', $dos->id_usuario)->first();
        if ($cursoB) {
            DB::table('auxiliar_curso')->updateOrInsert(
                ['id_auxiliar' => $auxB->id_usuario, 'id_curso' => $cursoB->id_curso],
                ['estado' => AccesoAuxiliarService::ESTADO_ACTIVO]
            );
        }
    }
}

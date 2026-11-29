<?php

/**
 * @file    CrearUsuarioAdminService.php
 *
 * @author  T1 - Tech One SRL
 *
 * @created 2026-11-30
 *
 * @description
 * Alta y edición de usuarios desde el administrador. Reutiliza lo existente:
 *
 *  - Auxiliar: delega en `CrearAuxiliarService` (alta transaccional, generación
 *    de usuario y contraseña, y envío de credenciales por correo). El admin no
 *    es docente, así que el auxiliar nace sin permiso de coordinador y sin
 *    docente responsable (se le puede asignar luego desde "Asignar auxiliar").
 *  - Docente: alta directa en estado `habilitada` (no pasa por la validación de
 *    dos docentes, HU 26, porque la crea el administrador), con usuario generado
 *    (`GeneradorNombreUsuarioService`) y contraseña aleatoria fuerte que se
 *    muestra una sola vez.
 *
 * La edición cambia nombre, apellido y correo de un docente o auxiliar (nunca
 * del administrador protegido). Todo queda en la bitácora. Autorización vía
 * `UsuarioPolicy` (actor administrador).
 *
 * @changelog
 * - 2026-11-30  [T1]  feat: alta de docente/auxiliar y edición desde el admin.
 *
 * @see  App\Services\Auxiliar\CrearAuxiliarService
 * @see  App\Services\Usuario\GeneradorNombreUsuarioService
 * @see  App\Policies\UsuarioPolicy
 */

namespace App\Services\Usuario;

use App\Enums\EstadoCuenta;
use App\Models\Rol;
use App\Models\Usuario;
use App\Services\Auxiliar\CrearAuxiliarService;
use App\Services\Bitacora\RegistrarBitacoraService;
use App\Support\DTO\DatosNuevoAuxiliar;
use App\Support\DTO\ResultadoCreacionAuxiliar;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class CrearUsuarioAdminService
{
    public function __construct(
        private readonly CrearAuxiliarService $crearAuxiliar,
        private readonly GeneradorNombreUsuarioService $generadorUsuario,
        private readonly RegistrarBitacoraService $bitacora,
    ) {}

    /**
     * Crea un docente habilitado. Devuelve el usuario y su contraseña en claro
     * (para mostrarla una sola vez).
     *
     * @return array{usuario: Usuario, password: string}
     *
     * @throws ValidationException Si faltan datos o el correo ya existe.
     */
    public function crearDocente(Usuario $actor, string $nombre, string $apellido, string $correo): array
    {
        Gate::forUser($actor)->authorize('gestionar', Usuario::class);

        $nombre = trim($nombre);
        $apellido = trim($apellido);
        $correo = trim($correo);

        $this->validarDatosBasicos($nombre, $apellido, $correo);

        $password = $this->contrasenaAleatoria();

        $docente = DB::transaction(function () use ($nombre, $apellido, $correo, $password): Usuario {
            DB::statement('LOCK TABLE usuario IN SHARE ROW EXCLUSIVE MODE');

            if ($this->existeCorreo($correo)) {
                throw ValidationException::withMessages(['correo' => 'Ya existe un usuario con este correo.']);
            }

            $id = ((int) Usuario::query()->max('id_usuario')) + 1;
            $usuario = (string) $this->generadorUsuario->generar($nombre, $apellido);

            $u = new Usuario;
            $u->id_usuario = $id;
            $u->cod_sis = 'DOC-'.$id;
            $u->correo = $correo;
            $u->password = Hash::make($password);
            $u->nombre_usuario = $usuario !== '' ? $usuario : 'docente'.$id;
            $u->nombre = $nombre;
            $u->apellido = $apellido;
            $u->estado_cuenta = EstadoCuenta::Habilitada->value;
            $u->es_protegido = false;
            $u->fecha_creacion = now();
            $u->save();

            DB::table('rol_usuario')->insertOrIgnore([
                'id_usuario' => $u->id_usuario,
                'id_rol' => $this->idRol(Rol::NOMBRE_DOCENTE),
            ]);

            return $u;
        });

        $this->bitacora->registrar(
            RegistrarBitacoraService::USUARIO_CREADO,
            $actor,
            'usuario',
            $docente->id_usuario,
            "Docente creado: {$docente->nombre_usuario}.",
        );

        return ['usuario' => $docente, 'password' => $password];
    }

    /**
     * Crea un auxiliar reutilizando el alta de auxiliares (envía credenciales
     * por correo). Devuelve el resultado del servicio reutilizado.
     *
     * @throws ValidationException Si el SIS, carnet o correo ya existen.
     */
    public function crearAuxiliar(
        Usuario $actor,
        string $nombre,
        string $apellido,
        string $correo,
        string $tipoAuxiliar,
        string $codSis,
        string $carnet,
    ): ResultadoCreacionAuxiliar {
        Gate::forUser($actor)->authorize('gestionar', Usuario::class);

        $datos = new DatosNuevoAuxiliar(
            nombre: trim($nombre),
            apellido: trim($apellido),
            tipoAuxiliar: $tipoAuxiliar,
            codSis: trim($codSis),
            carnet: trim($carnet),
            correo: trim($correo),
            puedeCrearAuxiliares: false,
        );

        $resultado = $this->crearAuxiliar->crear($datos, $actor);

        $this->bitacora->registrar(
            RegistrarBitacoraService::USUARIO_CREADO,
            $actor,
            'usuario',
            $resultado->auxiliar->id_usuario,
            "Auxiliar creado: {$resultado->auxiliar->nombre_usuario}.",
        );

        return $resultado;
    }

    /**
     * Edita nombre, apellido y correo de un docente o auxiliar. Nunca el admin
     * protegido ni uno mismo.
     *
     * @throws ValidationException Si faltan datos o el correo ya existe en otro.
     */
    public function editar(Usuario $actor, Usuario $objetivo, string $nombre, string $apellido, string $correo): void
    {
        Gate::forUser($actor)->authorize('administrarEstado', $objetivo);

        $nombre = trim($nombre);
        $apellido = trim($apellido);
        $correo = trim($correo);

        $this->validarDatosBasicos($nombre, $apellido, $correo);

        if ($this->existeCorreo($correo, exceptoId: (int) $objetivo->id_usuario)) {
            throw ValidationException::withMessages(['correo' => 'Ya existe otro usuario con este correo.']);
        }

        $objetivo->nombre = $nombre;
        $objetivo->apellido = $apellido;
        $objetivo->correo = $correo;
        $objetivo->save();

        $this->bitacora->registrar(
            RegistrarBitacoraService::USUARIO_EDITADO,
            $actor,
            'usuario',
            $objetivo->id_usuario,
            "Usuario editado: {$objetivo->nombre_usuario}.",
        );
    }

    private function validarDatosBasicos(string $nombre, string $apellido, string $correo): void
    {
        $errores = [];

        if ($nombre === '') {
            $errores['nombre'] = 'El nombre es obligatorio.';
        }
        if ($apellido === '') {
            $errores['apellido'] = 'El apellido es obligatorio.';
        }
        if ($correo === '' || filter_var($correo, FILTER_VALIDATE_EMAIL) === false) {
            $errores['correo'] = 'Ingresa un correo válido.';
        }

        if ($errores !== []) {
            throw ValidationException::withMessages($errores);
        }
    }

    private function existeCorreo(string $correo, ?int $exceptoId = null): bool
    {
        return Usuario::query()
            ->whereRaw('lower(btrim(correo)) = lower(?)', [$correo])
            ->when($exceptoId !== null, fn ($q) => $q->where('id_usuario', '!=', $exceptoId))
            ->exists();
    }

    private function idRol(string $nombre): int
    {
        return (int) Rol::query()->where('nombre_rol', $nombre)->value('id_rol');
    }

    private function contrasenaAleatoria(int $longitud = 14): string
    {
        $mayus = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $minus = 'abcdefghijkmnpqrstuvwxyz';
        $nums = '23456789';
        $simbolos = '!@#$%&*?-_+=';
        $todos = $mayus.$minus.$nums.$simbolos;
        $longitud = max(12, $longitud);

        $chars = [
            $mayus[random_int(0, strlen($mayus) - 1)],
            $minus[random_int(0, strlen($minus) - 1)],
            $nums[random_int(0, strlen($nums) - 1)],
            $simbolos[random_int(0, strlen($simbolos) - 1)],
        ];

        for ($i = count($chars); $i < $longitud; $i++) {
            $chars[] = $todos[random_int(0, strlen($todos) - 1)];
        }

        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }

        return implode('', $chars);
    }
}

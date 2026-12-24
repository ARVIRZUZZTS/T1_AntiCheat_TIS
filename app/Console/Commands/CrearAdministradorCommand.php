<?php

/**
 * @file    CrearAdministradorCommand.php
 *
 * @author  T1 - Tech One SRL
 *
 * @created 2026-11-30
 *
 * @description
 * Crea el usuario administrador protegido del sistema (solo usuario y
 * contraseña, sin correo). Es idempotente: si el administrador protegido ya
 * existe, no crea otro.
 *
 *   php artisan admin:crear --usuario=admin
 *
 * La contraseña se genera al azar en ese momento (mínimo 12 caracteres, con
 * mayúsculas, minúsculas, números y símbolos), se guarda con hash y se imprime
 * UNA sola vez en pantalla. Nunca se escribe en archivos, seeders ni logs.
 *
 * Como el administrador no tiene correo, no se envía ningún mensaje. Para
 * recuperar el acceso si se olvida la contraseña, se puede regenerar con
 * `--reset-password` (muestra una contraseña nueva, también una sola vez).
 *
 * @changelog
 * - 2026-11-30  [T1]  feat: comando idempotente de alta del administrador.
 *
 * @see  App\Services\Usuario\CrearAdministradorService
 */

namespace App\Console\Commands;

use App\Models\Usuario;
use App\Services\Usuario\CrearAdministradorService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Throwable;

class CrearAdministradorCommand extends Command
{
    /** @var string */
    protected $signature = 'admin:crear
        {--usuario=admin : Usuario de acceso del administrador}
        {--reset-password : Si ya existe, regenera y muestra una contraseña nueva}';

    /** @var string */
    protected $description = 'Crea el usuario administrador protegido (usuario y contraseña, sin correo).';

    public function handle(CrearAdministradorService $servicio): int
    {
        $usuario = trim((string) $this->option('usuario'));

        if ($usuario === '') {
            $this->error('El usuario no puede estar vacío (--usuario=admin).');

            return self::FAILURE;
        }

        $existente = $servicio->administradorProtegido();

        if ($existente !== null) {
            return $this->manejarExistente($existente, (bool) $this->option('reset-password'));
        }

        try {
            $contrasena = $this->generarContrasena();
            $admin = $servicio->crear($usuario, $contrasena);
        } catch (Throwable $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }

        $this->mostrarCredenciales((string) $admin->nombre_usuario, $contrasena, creado: true);

        return self::SUCCESS;
    }

    /**
     * El administrador protegido ya existe: sin `--reset-password` no hace nada
     * (idempotente); con la opción, regenera la contraseña y la muestra.
     */
    private function manejarExistente(Usuario $admin, bool $reset): int
    {
        if (! $reset) {
            $this->info("Ya existe el administrador protegido \"{$admin->nombre_usuario}\". No se crea otro.");
            $this->line('Para regenerar su contraseña: php artisan admin:crear --reset-password');

            return self::SUCCESS;
        }

        $contrasena = $this->generarContrasena();
        $admin->password = Hash::make($contrasena);
        $admin->save();

        $this->mostrarCredenciales((string) $admin->nombre_usuario, $contrasena, creado: false);

        return self::SUCCESS;
    }

    private function mostrarCredenciales(string $usuario, string $contrasena, bool $creado): void
    {
        $this->newLine();
        $this->info($creado ? 'Administrador creado.' : 'Contraseña del administrador regenerada.');
        $this->warn('Guarda esta contraseña ahora: se muestra una sola vez.');
        $this->newLine();
        $this->line("  Usuario:    <options=bold>{$usuario}</>");
        $this->line("  Contraseña: <options=bold>{$contrasena}</>");
        $this->newLine();
        $this->line('Ingresa en /login con ese usuario y contraseña. Se recomienda cambiarla luego.');
    }

    /**
     * Contraseña aleatoria fuerte: 16 caracteres con al menos una mayúscula, una
     * minúscula, un número y un símbolo. Usa random_int (CSPRNG).
     */
    private function generarContrasena(int $longitud = 16): string
    {
        $mayus = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $minus = 'abcdefghijkmnpqrstuvwxyz';
        $nums = '23456789';
        $simbolos = '!@#$%&*?-_+=';
        $todos = $mayus.$minus.$nums.$simbolos;

        $longitud = max(12, $longitud);

        $caracteres = [
            $mayus[random_int(0, strlen($mayus) - 1)],
            $minus[random_int(0, strlen($minus) - 1)],
            $nums[random_int(0, strlen($nums) - 1)],
            $simbolos[random_int(0, strlen($simbolos) - 1)],
        ];

        for ($i = count($caracteres); $i < $longitud; $i++) {
            $caracteres[] = $todos[random_int(0, strlen($todos) - 1)];
        }

        // Mezcla con Fisher-Yates y random_int para no dejar fijas las posiciones.
        for ($i = count($caracteres) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$caracteres[$i], $caracteres[$j]] = [$caracteres[$j], $caracteres[$i]];
        }

        return implode('', $caracteres);
    }
}

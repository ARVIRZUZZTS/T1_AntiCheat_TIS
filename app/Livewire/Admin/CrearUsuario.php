<?php

/**
 * @file    CrearUsuario.php
 *
 * @author  T1 - Tech One SRL
 *
 * Alta administrativa de docentes y auxiliares.
 * La contraseña docente se muestra una vez; la del auxiliar se envía por correo.
 *
 * @changelog
 * - [T1] Formulario administrativo de creación de usuarios.
 */

namespace App\Livewire\Admin;

use App\Models\Usuario;
use App\Services\Usuario\CrearUsuarioAdminService;
use App\Support\DTO\DatosNuevoAuxiliar;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Throwable;

class CrearUsuario extends Component
{
    public string $tipo = 'docente';

    public string $nombre = '';

    public string $apellido = '';

    public string $correo = '';

    // Solo auxiliar.
    public string $tipoAuxiliar = DatosNuevoAuxiliar::TIPO_UMSS;

    public string $codSis = '';

    public string $carnet = '';

    public string $error = '';

    /** @var array<string,string> */
    public array $errores = [];

    public bool $modalExito = false;

    public string $mensajeExito = '';

    public string $usuarioCreado = '';

    public string $passwordGenerada = '';

    public function crear(): void
    {
        $this->error = '';
        $this->errores = [];

        $actor = auth()->user();
        abort_unless($actor instanceof Usuario, 401);

        try {
            if ($this->tipo === 'auxiliar') {
                $resultado = app(CrearUsuarioAdminService::class)->crearAuxiliar(
                    $actor, $this->nombre, $this->apellido, $this->correo,
                    $this->tipoAuxiliar, $this->codSis, $this->carnet,
                );

                $this->usuarioCreado = (string) $resultado->auxiliar->nombre_usuario;
                $this->passwordGenerada = '';
                $this->mensajeExito = $resultado->credencialesEnviadas
                    ? 'Auxiliar creado. Las credenciales se enviaron a su correo.'
                    : 'Auxiliar creado. No se pudo enviar el correo; reenvíalo desde la lista de auxiliares.';
            } else {
                $resultado = app(CrearUsuarioAdminService::class)->crearDocente(
                    $actor, $this->nombre, $this->apellido, $this->correo,
                );

                $this->usuarioCreado = (string) $resultado['usuario']->nombre_usuario;
                $this->passwordGenerada = $resultado['password'];
                $this->mensajeExito = 'Docente creado. Entrega estas credenciales (se muestran una sola vez).';
            }

            $this->modalExito = true;
            $this->reset(['nombre', 'apellido', 'correo', 'codSis', 'carnet']);
        } catch (ValidationException $e) {
            $this->errores = collect($e->errors())->map(fn ($m) => $m[0] ?? '')->all();
        } catch (AuthorizationException) {
            $this->error = 'No tienes permiso para crear usuarios.';
        } catch (Throwable $e) {
            report($e);
            $this->error = 'No se pudo crear el usuario.';
        }
    }

    public function cerrarModal(): void
    {
        $this->modalExito = false;
        $this->passwordGenerada = '';
        $this->usuarioCreado = '';
        $this->mensajeExito = '';
    }

    public function render(): View
    {
        return view('livewire.admin.crear-usuario')->extends('layouts.app');
    }
}

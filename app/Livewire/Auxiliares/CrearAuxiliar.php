<?php

/**
 * @file    CrearAuxiliar.php
 *
 * @author  Diego Tejerina <josediegotejerinamolina@gmail.com>
 *
 * @updated 2026-11-28
 *
 * Valida y confirma la creación de auxiliares y el envío de sus credenciales.
 * Los permisos de coordinación se asignan después del alta.
 *
 * @changelog
 * - [Diego Tejerina] Página de alta, confirmación y credenciales.
 * - [Valery D. Ortuno P] Vista previa de usuario y permisos en asignaciones.
 */

namespace App\Livewire\Auxiliares;

use App\Models\Usuario;
use App\Services\Auxiliar\CrearAuxiliarService;
use App\Services\Usuario\GeneradorNombreUsuarioService;
use App\Support\DTO\DatosNuevoAuxiliar;
use App\Support\Validadores;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Livewire\Attributes\Computed;
use Livewire\Component;

class CrearAuxiliar extends Component
{
    public string $nombre = '';

    public string $apellido = '';

    public string $tipoAuxiliar = DatosNuevoAuxiliar::TIPO_UMSS;

    public string $codSis = '';

    public string $carnet = '';

    public string $correo = '';

    /** true mientras se muestra el modal de confirmación. */
    public bool $confirmando = false;

    /** Usuario generado que se mostrará en la confirmación (aux.nombre.apellido). */
    public string $usuarioPreview = '';

    /**
     * Usuario de acceso que se generará, para verlo en vivo al escribir nombre
     * y apellido ('' si falta alguno). Usa el mismo generador que el alta.
     */
    #[Computed]
    public function usuarioVista(): string
    {
        $nombre = $this->limpiar($this->nombre);
        $apellido = $this->limpiar($this->apellido);

        if ($nombre === '' || $apellido === '') {
            return '';
        }

        return app(GeneradorNombreUsuarioService::class)->generar(
            $nombre,
            $apellido,
            GeneradorNombreUsuarioService::PREFIJO_AUXILIAR,
        );
    }

    /** Al pasar a externo se limpia el código SIS (el carnet aplica a ambos). */
    public function updatedTipoAuxiliar(): void
    {
        if ($this->tipoAuxiliar !== DatosNuevoAuxiliar::TIPO_UMSS) {
            $this->codSis = '';
        }
    }

    /**
     * Valida los datos y, si están bien y no hay duplicados, calcula el usuario
     * generado y abre el modal de confirmación.
     */
    public function revisar(): void
    {
        $this->validate(
            Validadores::reglasAuxiliar($this->tipoAuxiliar),
            Validadores::mensajesAuxiliar(),
        );

        $datos = $this->datos();
        app(CrearAuxiliarService::class)->revisarDuplicados($datos);

        $this->usuarioPreview = app(GeneradorNombreUsuarioService::class)->generar(
            $datos->nombre,
            $datos->apellido,
            GeneradorNombreUsuarioService::PREFIJO_AUXILIAR,
        );

        $this->confirmando = true;
    }

    /** Cierra el modal sin crear y vuelve al formulario. */
    public function cancelarConfirmacion(): void
    {
        $this->confirmando = false;
    }

    /**
     * Crea el auxiliar y vuelve a la lista con el aviso de éxito. Si el correo
     * con las credenciales no se pudo enviar, lo indica para que se reenvíe.
     */
    public function confirmar(): RedirectResponse
    {
        $resultado = app(CrearAuxiliarService::class)->crear($this->datos(), $this->creador());

        return redirect()
            ->route('auxiliares')
            ->with('auxiliarCreado', [
                'id' => $resultado->auxiliar->id_usuario,
                'credencialesEnviadas' => $resultado->credencialesEnviadas,
            ]);
    }

    public function render(): View
    {
        return view('livewire.auxiliares.crear-auxiliar')->extends('layouts.app');
    }

    /** Datos normalizados del formulario. */
    private function datos(): DatosNuevoAuxiliar
    {
        return new DatosNuevoAuxiliar(
            nombre: $this->limpiar($this->nombre),
            apellido: $this->limpiar($this->apellido),
            tipoAuxiliar: $this->tipoAuxiliar,
            codSis: trim($this->codSis),
            carnet: trim($this->carnet),
            correo: trim($this->correo),
        );
    }

    private function creador(): Usuario
    {
        $usuario = auth()->user();
        abort_unless($usuario instanceof Usuario, 401);

        return $usuario;
    }

    /** Recorta y colapsa espacios internos sin tocar letras, apóstrofos ni guiones. */
    private function limpiar(string $valor): string
    {
        return (string) preg_replace('/\s+/u', ' ', trim($valor));
    }
}

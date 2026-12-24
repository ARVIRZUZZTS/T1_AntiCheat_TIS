<?php

/**
 * @file    ValidarRegistros.php
 *
 * @author  Valery D. Ortuno P <valerydariana98@gmail.com>
 *
 * Pantalla de validación de registros docentes (HU 26).
 * La cuenta se habilita con dos aprobaciones o se rechaza con un motivo.
 *
 * @changelog
 * - [Valery D. Ortuno P] Revisión y validación de solicitudes.
 */

namespace App\Livewire\Docentes;

use App\Services\Docente\ListarSolicitudesRegistroService;
use App\Services\Docente\ValidarRegistroDocenteService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Component;

class ValidarRegistros extends Component
{
    /** Aviso del resultado de la última acción (vacío si no hay). */
    public string $mensaje = '';

    /** 'success' o 'danger', el tipo del aviso. */
    public string $tipoMensaje = 'success';

    /**
     * Solicitudes pendientes, de la más antigua a la más reciente.
     *
     * @return Collection<int, array<string, mixed>>
     */
    #[Computed]
    public function solicitudes(): Collection
    {
        return app(ListarSolicitudesRegistroService::class)->ejecutar((int) auth()->id());
    }

    /** Aprueba la solicitud: suma una verificación. */
    public function aprobar(int $idSolicitante): void
    {
        try {
            $resultado = app(ValidarRegistroDocenteService::class)->aprobar($idSolicitante, (int) auth()->id());
        } catch (InvalidArgumentException $error) {
            $this->avisar($error->getMessage(), 'danger');

            return;
        }

        $this->avisar($resultado['habilitada']
            ? 'Registro exitoso: la cuenta de '.$resultado['nombre'].' quedo habilitada.'
            : 'Aprobaste el registro de '.$resultado['nombre'].' ('.$resultado['aprobaciones'].' de '
                .ValidarRegistroDocenteService::APROBACIONES_REQUERIDAS.' verificaciones).');
    }

    /**
     * Desaprueba la solicitud: la cuenta queda rechazada.
     *
     * @return string Error para mostrar en el modal, vacío si se registró.
     */
    public function desaprobar(int $idSolicitante, ?string $motivo = null): string
    {
        try {
            $resultado = app(ValidarRegistroDocenteService::class)->desaprobar($idSolicitante, (int) auth()->id(), $motivo);
        } catch (InvalidArgumentException $error) {
            // Un motivo inválido se corrige en el modal; el resto va al aviso.
            if (in_array($error->getMessage(), [
                ValidarRegistroDocenteService::MENSAJE_MOTIVO_REQUERIDO,
                ValidarRegistroDocenteService::MENSAJE_MOTIVO_LARGO,
            ], true)) {
                $this->skipRender();

                return $error->getMessage();
            }

            $this->avisar($error->getMessage(), 'danger');

            return '';
        }

        $this->avisar('Rechazaste el registro de '.$resultado['nombre'].'.');

        return '';
    }

    public function cerrarMensaje(): void
    {
        $this->mensaje = '';
    }

    public function render(): View
    {
        return view('livewire.docentes.validar-registros');
    }

    private function avisar(string $mensaje, string $tipo = 'success'): void
    {
        $this->mensaje = $mensaje;
        $this->tipoMensaje = $tipo;
        unset($this->solicitudes);

        // El contador del sidebar está fuera del componente: se le avisa.
        $this->dispatch('solicitudes-registro', pendientes: $this->solicitudes->count());
    }
}

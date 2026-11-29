<?php

namespace App\Livewire\Perfil;

use App\Models\Usuario;
use App\Services\Auth\CambiarContrasenaService;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class CambiarContrasena extends Component
{
    public string $contrasenaActual = '';

    public string $contrasena = '';

    public string $confirmarContrasena = '';

    public string $mensajeExito = '';

    protected function messages(): array
    {
        return [
            'contrasenaActual.required' => 'La contraseña actual es obligatoria',
            'contrasena.required' => 'La contraseña es obligatoria',
            'contrasena.min' => 'La contraseña debe tener al menos 8 caracteres',
            'confirmarContrasena.required' => 'La confirmación de contraseña es obligatoria',
            'confirmarContrasena.same' => 'Las contraseñas no coinciden',
        ];
    }

    public function guardar(): void
    {
        $this->mensajeExito = '';

        $this->validate([
            'contrasenaActual' => ['required'],
            'contrasena' => ['required', 'min:8'],
            'confirmarContrasena' => ['required', 'same:contrasena'],
        ], $this->messages());

        $usuario = auth()->user();
        abort_unless($usuario instanceof Usuario, 401);

        try {
            app(CambiarContrasenaService::class)->cambiar(
                $usuario,
                $this->contrasenaActual,
                $this->contrasena,
                $this->confirmarContrasena
            );
        } catch (ValidationException $error) {
            $this->setErrorBag($error->validator->errors());

            return;
        }

        $this->reset(['contrasenaActual', 'contrasena', 'confirmarContrasena']);
        $this->mensajeExito = CambiarContrasenaService::MENSAJE_EXITO;
    }

    public function render(): View
    {
        return view('livewire.perfil.cambiar-contrasena')->extends('layouts.app');
    }
}

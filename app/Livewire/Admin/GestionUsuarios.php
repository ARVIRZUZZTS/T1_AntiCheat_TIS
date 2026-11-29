<?php

/**
 * @file    GestionUsuarios.php
 *
 * @author  T1 - Tech One SRL
 *
 * @created 2026-11-30
 *
 * @description
 * Sección "Usuarios" del administrador: lista de docentes y auxiliares con su
 * rol y estado, buscador y acciones por fila: habilitar/deshabilitar, eliminar
 * (lógico) y restablecer contraseña. Las reglas (actor administrador; nunca
 * sobre el usuario protegido ni sobre sí mismo) y la bitácora las resuelven
 * `UsuarioPolicy` y `GestionarUsuarioService`. El usuario protegido aparece en
 * la lista marcado y sin acciones.
 *
 * @changelog
 * - 2026-11-30  [T1]  feat: creación inicial (listar, habilitar/deshabilitar,
 *   eliminar lógico, restablecer contraseña).
 *
 * @see  App\Services\Usuario\ListarUsuariosService
 * @see  App\Services\Usuario\GestionarUsuarioService
 */

namespace App\Livewire\Admin;

use App\Enums\EstadoCuenta;
use App\Models\Usuario;
use App\Services\Usuario\CrearUsuarioAdminService;
use App\Services\Usuario\GestionarUsuarioService;
use App\Services\Usuario\ListarUsuariosService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Throwable;

class GestionUsuarios extends Component
{
    public const POR_PAGINA = 10;

    public string $busqueda = '';

    public int $pagina = 1;

    public string $mensaje = '';

    public string $error = '';

    /** Modal de confirmación de eliminación. */
    public bool $modalEliminar = false;

    public ?int $objetivoId = null;

    public string $objetivoNombre = '';

    /** Modal con la contraseña restablecida (se muestra una sola vez). */
    public bool $modalPassword = false;

    public string $passwordGenerada = '';

    /** Modal de edición de datos. */
    public bool $modalEditar = false;

    public ?int $editarId = null;

    public string $editNombre = '';

    public string $editApellido = '';

    public string $editCorreo = '';

    /** @var array<string,string> */
    public array $erroresEdit = [];

    /** @var list<array<string,mixed>>|null */
    private ?array $cache = null;

    public function updated(string $propiedad): void
    {
        if ($propiedad === 'busqueda') {
            $this->pagina = 1;
        }
    }

    public function irAPagina(int $pagina): void
    {
        $this->pagina = max(1, $pagina);
    }

    public function habilitar(int $id): void
    {
        $this->accion(fn (Usuario $actor, Usuario $o) => app(GestionarUsuarioService::class)->habilitar($actor, $o), $id, 'Cuenta habilitada.');
    }

    public function deshabilitar(int $id): void
    {
        $this->accion(fn (Usuario $actor, Usuario $o) => app(GestionarUsuarioService::class)->deshabilitar($actor, $o), $id, 'Cuenta deshabilitada.');
    }

    public function confirmarEliminar(int $id): void
    {
        $fila = collect($this->datos())->firstWhere('id', $id);

        if ($fila === null || $fila['protegido']) {
            return;
        }

        $this->objetivoId = $id;
        $this->objetivoNombre = (string) $fila['nombre'];
        $this->error = '';
        $this->modalEliminar = true;
    }

    public function eliminar(): void
    {
        if ($this->objetivoId === null) {
            return;
        }

        $id = $this->objetivoId;
        $this->modalEliminar = false;
        $this->objetivoId = null;

        $this->accion(fn (Usuario $actor, Usuario $o) => app(GestionarUsuarioService::class)->eliminar($actor, $o), $id, 'Cuenta eliminada.');
    }

    public function restablecer(int $id): void
    {
        $actor = $this->actor();

        try {
            $objetivo = Usuario::query()->findOrFail($id);
            $nueva = app(GestionarUsuarioService::class)->restablecerContrasena($actor, $objetivo);

            $this->passwordGenerada = $nueva;
            $this->objetivoNombre = (string) $objetivo->nombre_usuario;
            $this->modalPassword = true;
            $this->error = '';
        } catch (AuthorizationException) {
            $this->error = 'No tienes permiso para esta acción.';
        } catch (Throwable $e) {
            report($e);
            $this->error = 'No se pudo restablecer la contraseña.';
        }
    }

    public function abrirEditar(int $id): void
    {
        $objetivo = Usuario::query()->find($id);

        if ($objetivo === null || $objetivo->estaProtegido()) {
            return;
        }

        $this->editarId = $id;
        $this->editNombre = (string) ($objetivo->nombre ?? '');
        $this->editApellido = (string) ($objetivo->apellido ?? '');
        $this->editCorreo = (string) ($objetivo->correo ?? '');
        $this->erroresEdit = [];
        $this->modalEditar = true;
    }

    public function guardarEdicion(): void
    {
        if ($this->editarId === null) {
            return;
        }

        $this->erroresEdit = [];

        try {
            $objetivo = Usuario::query()->findOrFail($this->editarId);
            app(CrearUsuarioAdminService::class)->editar(
                $this->actor(), $objetivo, $this->editNombre, $this->editApellido, $this->editCorreo,
            );
            $this->mensaje = 'Usuario actualizado.';
            $this->cerrarModales();
        } catch (ValidationException $e) {
            $this->erroresEdit = collect($e->errors())->map(fn ($m) => $m[0] ?? '')->all();
        } catch (AuthorizationException) {
            $this->error = 'No tienes permiso para editar a este usuario.';
            $this->cerrarModales();
        } catch (Throwable $e) {
            report($e);
            $this->error = 'No se pudo actualizar el usuario.';
            $this->cerrarModales();
        }
    }

    public function cerrarModales(): void
    {
        $this->modalEliminar = false;
        $this->modalPassword = false;
        $this->modalEditar = false;
        $this->objetivoId = null;
        $this->objetivoNombre = '';
        $this->passwordGenerada = '';
        $this->editarId = null;
    }

    /**
     * Ejecuta una acción del servicio sobre el objetivo y traduce los errores.
     *
     * @param  callable(Usuario, Usuario):void  $accion
     */
    private function accion(callable $accion, int $id, string $exito): void
    {
        $this->mensaje = '';
        $this->error = '';

        try {
            $objetivo = Usuario::query()->findOrFail($id);
            $accion($this->actor(), $objetivo);
            $this->mensaje = $exito;
        } catch (AuthorizationException) {
            $this->error = 'No se puede aplicar esta acción a este usuario.';
        } catch (Throwable $e) {
            report($e);
            $this->error = 'No se pudo completar la acción.';
        }
    }

    private function actor(): Usuario
    {
        $actor = auth()->user();
        abort_unless($actor instanceof Usuario, 401);

        return $actor;
    }

    /** @return list<array<string,mixed>> */
    private function datos(): array
    {
        if ($this->cache === null) {
            $this->cache = app(ListarUsuariosService::class)->ejecutar();
        }

        return $this->cache;
    }

    /** @return Collection<int, array<string,mixed>> */
    private function filtradas(): Collection
    {
        $filas = collect($this->datos());
        $termino = mb_strtolower(trim($this->busqueda));

        if ($termino !== '') {
            $filas = $filas->filter(function (array $f) use ($termino): bool {
                $texto = mb_strtolower(implode(' ', [$f['nombre'], $f['usuario'], $f['correo'], implode(' ', $f['roles'])]));

                return mb_strpos($texto, $termino) !== false;
            });
        }

        return $filas->values();
    }

    public function render(): View
    {
        $filtradas = $this->filtradas();
        $total = $filtradas->count();
        $totalPaginas = max(1, (int) ceil($total / self::POR_PAGINA));
        $this->pagina = min(max(1, $this->pagina), $totalPaginas);

        $usuarios = $filtradas
            ->slice(($this->pagina - 1) * self::POR_PAGINA, self::POR_PAGINA)
            ->values();

        return view('livewire.admin.gestion-usuarios', [
            'usuarios' => $usuarios,
            'total' => $total,
            'totalPaginas' => $totalPaginas,
            'estados' => [
                EstadoCuenta::Habilitada->value => 'Habilitada',
                EstadoCuenta::Deshabilitada->value => 'Deshabilitada',
                EstadoCuenta::Eliminada->value => 'Eliminada',
                EstadoCuenta::Pendiente->value => 'Pendiente',
                EstadoCuenta::PendienteCorreo->value => 'Pendiente correo',
                EstadoCuenta::Rechazada->value => 'Rechazada',
            ],
        ])->extends('layouts.app');
    }
}

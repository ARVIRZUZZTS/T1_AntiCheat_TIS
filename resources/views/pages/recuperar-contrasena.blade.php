@extends('layouts.guest')

@section('title', 'Recuperar contraseña')

@section('brand')
    @include('partials.marca-invitado', [
        'titulo1' => 'Recupera tu acceso',
        'titulo2' => 'al Control de Ingreso',
        'descripcion' => 'Te enviaremos un código de 8 dígitos a tu correo para que elijas una contraseña nueva.',
        'stats' => false,
    ])
@endsection

@section('content')
    <div class="w-full max-w-md" x-data="{
        paso: 1,
        correo: '',
        codigo: '',
        contrasena: '',
        confirmarContrasena: '',
        enviando: false,
        exito: false,
        mensaje: '',
        mensajeExito: '',
        errores: {},
        segundos: {{ (int) config('codigos.reenvio_segundos') }},
        contador: 0,
        intervalo: null,

        async post(url, cuerpo) {
            const respuesta = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                },
                body: JSON.stringify(cuerpo)
            });
            const datos = await respuesta.json().catch(() => ({}));
            if (!respuesta.ok) {
                throw datos;
            }
            return datos;
        },

        async pedirCodigo() {
            if (this.enviando) return;
            this.errores = {};
            this.mensaje = '';
            if (!this.correo.trim()) {
                this.errores.correo = 'El correo electrónico es obligatorio';
                return;
            }
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.correo.trim())) {
                this.errores.correo = 'El correo electrónico no es válido';
                return;
            }
            this.enviando = true;
            try {
                await this.post(@js(route('api.auth.recuperar-codigo')), { correo: this.correo.trim() });
                this.paso = 2;
                this.iniciarContador();
            } catch (datos) {
                this.mensaje = (datos && datos.mensaje) || 'No se pudo conectar con el servidor. Inténtalo nuevamente.';
            } finally {
                this.enviando = false;
            }
        },

        iniciarContador() {
            clearInterval(this.intervalo);
            this.contador = this.segundos;
            this.intervalo = setInterval(() => {
                if (this.contador > 0) {
                    this.contador--;
                } else {
                    clearInterval(this.intervalo);
                }
            }, 1000);
        },

        validarContrasena() {
            this.errores = {};
            if (!/^\d{8}$/.test(this.codigo.trim())) {
                this.errores.codigo = 'El código debe tener 8 dígitos';
            }
            const clave = this.contrasena.trim();
            const confirmacion = this.confirmarContrasena.trim();
            if (!clave) {
                this.errores.contrasena = 'La contraseña es obligatoria';
            } else if (clave.length < 8) {
                this.errores.contrasena = 'La contraseña debe tener al menos 8 caracteres';
            }
            if (!confirmacion) {
                this.errores.confirmarContrasena = 'La confirmación de contraseña es obligatoria';
            } else if (clave !== confirmacion) {
                this.errores.confirmarContrasena = 'Las contraseñas no coinciden';
            }
            return Object.keys(this.errores).length === 0;
        },

        async restablecer() {
            if (this.enviando || !this.validarContrasena()) return;
            this.mensaje = '';
            this.enviando = true;
            try {
                const datos = await this.post(@js(route('api.auth.restablecer-contrasena')), {
                    correo: this.correo.trim(),
                    codigo: this.codigo.trim(),
                    contrasena: this.contrasena,
                    confirmarContrasena: this.confirmarContrasena
                });
                this.mensajeExito = datos.mensaje;
                this.exito = true;
            } catch (datos) {
                if (datos && datos.errors) {
                    this.errores = datos.errors;
                } else {
                    this.mensaje = 'No se pudo conectar con el servidor. Inténtalo nuevamente.';
                }
            } finally {
                this.enviando = false;
            }
        }
    }">
        <h2 class="mb-6 text-2xl font-semibold text-heading">Recuperar contraseña</h2>

        <div x-cloak x-show="exito">
            <x-ui.alert type="success" title="Listo">
                <span x-text="mensajeExito"></span>
                <a href="{{ route('login') }}" class="mt-2 block font-semibold underline">Ir a iniciar sesión</a>
            </x-ui.alert>
        </div>

        <div x-cloak x-show="!exito">
            <p x-cloak x-show="mensaje" x-text="mensaje" role="status"
               class="mb-4 text-sm text-fg-brand"></p>

            <form x-cloak x-show="paso === 1" @submit.prevent="pedirCodigo()" class="space-y-4">
                <p class="text-sm text-body">Ingresa el correo con el que te registraste. Te enviaremos un código para continuar.</p>
                <div>
                    <x-ui.input name="correo" label="Correo electrónico" type="email"
                                placeholder="nombre@correo.com" required autocomplete="email"
                                x-model="correo" x-bind:aria-invalid="!!errores.correo" />
                    <p x-text="errores.correo || ''" aria-live="polite"
                       class="min-h-4 text-sm text-fg-danger-strong"></p>
                </div>
                <x-ui.button type="submit" class="w-full justify-center" x-bind:disabled="enviando">
                    <span x-text="enviando ? 'Enviando...' : 'Enviar código'"></span>
                </x-ui.button>
            </form>

            <form x-cloak x-show="paso === 2" @submit.prevent="restablecer()" class="space-y-4">
                <p class="break-words text-sm text-body">
                    Enviamos un código a <span class="font-semibold text-heading" x-text="correo"></span>.
                </p>
                <div>
                    <x-ui.input name="codigo" label="Código de verificación" type="text"
                                placeholder="00000000" required inputmode="numeric" maxlength="8"
                                autocomplete="one-time-code" x-model="codigo"
                                x-bind:aria-invalid="!!errores.codigo" />
                    <p x-text="errores.codigo || ''" aria-live="polite"
                       class="min-h-4 text-sm text-fg-danger-strong"></p>
                </div>
                <div>
                    <x-ui.input name="contrasena" label="Contraseña nueva" type="password"
                                required autocomplete="new-password" x-model="contrasena"
                                x-bind:aria-invalid="!!errores.contrasena" />
                    <p x-text="errores.contrasena || ''" aria-live="polite"
                       class="min-h-4 text-sm text-fg-danger-strong"></p>
                </div>
                <div>
                    <x-ui.input name="confirmarContrasena" label="Confirmar contraseña" type="password"
                                required autocomplete="new-password" x-model="confirmarContrasena"
                                x-bind:aria-invalid="!!errores.confirmarContrasena" />
                    <p x-text="errores.confirmarContrasena || ''" aria-live="polite"
                       class="min-h-4 text-sm text-fg-danger-strong"></p>
                </div>
                <x-ui.button type="submit" class="w-full justify-center" x-bind:disabled="enviando">
                    <span x-text="enviando ? 'Guardando...' : 'Guardar contraseña'"></span>
                </x-ui.button>
                <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                    <button type="button" class="font-semibold text-fg-brand disabled:cursor-not-allowed disabled:text-body"
                            @click="pedirCodigo()" x-bind:disabled="contador > 0 || enviando">
                        <span x-show="contador === 0">Reenviar código</span>
                        <span x-show="contador > 0" x-text="'Reenviar en ' + contador + ' s'"></span>
                    </button>
                    <button type="button" class="font-semibold text-fg-brand" @click="paso = 1">Cambiar correo</button>
                </div>
            </form>
        </div>

        <p class="mt-4 text-center text-sm text-body">
            <a href="{{ route('login') }}" class="font-semibold text-fg-brand">Volver al inicio de sesión</a>
        </p>
    </div>
@endsection

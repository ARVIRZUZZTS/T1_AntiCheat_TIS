<?php

/**
 * @file    CredencialesAuxiliarMail.php
 *
 * @author  Diego Tejerina <josediegotejerinamolina@gmail.com>
 *
 * Correo de credenciales enviado al auxiliar recién creado.
 * La contraseña no se envía al creador.
 *
 * @changelog
 * - [Diego Tejerina] Envío de credenciales al auxiliar.
 */

namespace App\Mail;

use App\Models\Usuario;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CredencialesAuxiliarMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  Usuario  $auxiliar         Auxiliar que recibe sus credenciales.
     * @param  string   $contrasenaPlana  Contraseña en claro (solo para este correo).
     */
    public function __construct(
        public readonly Usuario $auxiliar,
        public readonly string $contrasenaPlana,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Tus credenciales de acceso — Control de Ingreso (TechOne)',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.credenciales-auxiliar',
            with: [
                'nombreCompleto' => $this->nombreCompleto(),
                'usuario' => (string) $this->auxiliar->nombre_usuario,
                'contrasena' => $this->contrasenaPlana,
                'urlLogin' => route('login'),
            ],
        );
    }

    private function nombreCompleto(): string
    {
        return trim(trim((string) ($this->auxiliar->nombre ?: $this->auxiliar->nombre_usuario)).' '.trim((string) $this->auxiliar->apellido));
    }
}

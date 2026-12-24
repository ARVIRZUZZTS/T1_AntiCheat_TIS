<?php

/**
 * @file    AuxiliarCreadoMail.php
 *
 * @author  Diego Tejerina <josediegotejerinamolina@gmail.com>
 *
 * Avisa de la creación de un auxiliar al creador y, si corresponde, al docente.
 * El aviso no incluye la contraseña.
 *
 * @changelog
 * - [Diego Tejerina] Aviso de cuenta creada.
 */

namespace App\Mail;

use App\Models\Usuario;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AuxiliarCreadoMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  Usuario  $auxiliar  Auxiliar recién creado.
     */
    public function __construct(public readonly Usuario $auxiliar)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Se creó una cuenta de auxiliar — Control de Ingreso (TechOne)',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.auxiliar-creado',
            with: [
                'nombreCompleto' => $this->nombreCompleto(),
                'correoAuxiliar' => (string) $this->auxiliar->correo,
            ],
        );
    }

    private function nombreCompleto(): string
    {
        return trim(trim((string) ($this->auxiliar->nombre ?: $this->auxiliar->nombre_usuario)).' '.trim((string) $this->auxiliar->apellido));
    }
}

<?php

/**
 * @file    ConfirmarRegistroDocenteMail.php
 *
 * @author  Diego Tejerina <josediegotejerinamolina@gmail.com>
 *
 * Confirmación de registro institucional mediante enlace firmado temporal (HU 27).
 *
 * @changelog
 * - [Diego Tejerina] Correo de confirmación para docentes.
 */

namespace App\Mail;

use App\Models\Usuario;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\Queue\SerializesModels;

class ConfirmarRegistroDocenteMail extends Mailable
{
    use Queueable, SerializesModels;

    /** Horas que el enlace de confirmación sigue siendo válido. */
    public const HORAS_VALIDEZ = 24;

    /**
     * @param  Usuario  $docente  Docente que debe confirmar su correo.
     */
    public function __construct(public readonly Usuario $docente)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Confirma tu registro en Control de Ingreso (TechOne)',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.confirmar-registro-docente',
            with: [
                'nombreCompleto' => $this->nombreCompleto(),
                'urlConfirmacion' => $this->urlConfirmacion(),
            ],
        );
    }

    /**
     * Enlace firmado y temporal que habilita la cuenta al abrirlo.
     */
    private function urlConfirmacion(): string
    {
        return URL::temporarySignedRoute(
            'registro.confirmar',
            Carbon::now()->addHours(self::HORAS_VALIDEZ),
            ['usuario' => $this->docente->getKey()],
        );
    }

    private function nombreCompleto(): string
    {
        return trim(trim((string) ($this->docente->nombre ?: $this->docente->nombre_usuario)).' '.trim($this->docente->apellido));
    }
}

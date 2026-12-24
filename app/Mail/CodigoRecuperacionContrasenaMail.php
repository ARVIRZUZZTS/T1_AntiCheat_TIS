<?php

namespace App\Mail;

use App\Models\Usuario;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CodigoRecuperacionContrasenaMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Usuario $usuario,
        public readonly string $codigo,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Tu código para recuperar la contraseña',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.codigo-recuperacion-contrasena',
            with: [
                'nombreCompleto' => $this->nombreCompleto(),
                'codigo' => $this->codigo,
                'minutos' => (int) config('codigos.minutos_validez'),
            ],
        );
    }

    private function nombreCompleto(): string
    {
        return trim(trim((string) ($this->usuario->nombre ?: $this->usuario->nombre_usuario)).' '.trim((string) $this->usuario->apellido));
    }
}

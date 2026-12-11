<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ReparaliVerificationCodeMail extends Mailable
{
    public function __construct(public string $code)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Réparali • Votre code de connexion'
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.reparali.verification-code',
            text: 'emails.reparali.verification-code-text',
            with: [
                'digits' => str_split($this->code),
                'year' => now()->year,
            ],
        );
    }
}

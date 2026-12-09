<?php

namespace App\Mail;

use App\Models\Concert;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ResetCodeMail extends Mailable
{
    public function __construct(public string $code, public int $minutes)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Kode reset password ' . config('app.name') . ': ' . $this->code);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.reset-code', with: ['theme' => Concert::adminTheme()]);
    }
}

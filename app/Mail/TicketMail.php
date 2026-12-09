<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class TicketMail extends Mailable
{
    public function __construct(public Order $order)
    {
    }

    public function envelope(): Envelope
    {
        $c = $this->order->concert->publishedContent();
        $title = trim($c['meta']['title'] . ' ' . $c['meta']['titleAccent']) ?: $this->order->concert->label();

        return new Envelope(subject: __('E-tiket :title (:code)', ['title' => $title, 'code' => $this->order->code]));
    }

    public function content(): Content
    {
        $c = $this->order->concert->publishedContent();

        return new Content(view: 'emails.ticket', with: [
            'order' => $this->order,
            'tickets' => $this->order->tickets,
            'meta' => $c['meta'],
            'theme' => $c['theme'],
        ]);
    }
}

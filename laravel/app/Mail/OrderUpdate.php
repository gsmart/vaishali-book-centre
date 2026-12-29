<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** One short email when an order is made, paid or refunded. */
class OrderUpdate extends Mailable
{
    public function __construct(
        public Order $order,
        public string $title,
        public string $text,
        public string $url,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "{$this->title} ({$this->order->code()})");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.order-update');
    }
}

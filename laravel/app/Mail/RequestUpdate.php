<?php

namespace App\Mail;

use App\Models\DesignRequest;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** One short email for every step of a design request. What people wrote is only on the page, never in the email. */
class RequestUpdate extends Mailable
{
    public function __construct(
        public DesignRequest $designRequest,
        public string $title,
        public string $text,
        public string $url,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->title);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.request-update');
    }
}

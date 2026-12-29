<?php

namespace App\Mail;

use App\Models\DesignerProfile;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Tells the team that a designer profile is waiting. */
class ProfileSubmitted extends Mailable
{
    public function __construct(public DesignerProfile $profile) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Designer profile to approve: {$this->profile->code()}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.profile-submitted');
    }
}

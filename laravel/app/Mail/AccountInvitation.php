<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** A link to choose a password, made by the team. */
class AccountInvitation extends Mailable
{
    public function __construct(public User $user, public string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Choose your Vaishali Book Centre password');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.account-invitation');
    }
}

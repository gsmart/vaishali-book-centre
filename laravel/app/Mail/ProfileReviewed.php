<?php

namespace App\Mail;

use App\Enums\ProfileStatus;
use App\Models\DesignerProfile;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Tells the designer what the team decided. */
class ProfileReviewed extends Mailable
{
    public function __construct(public DesignerProfile $profile) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: match ($this->profile->status) {
            ProfileStatus::Approved => 'Your designer profile is approved',
            ProfileStatus::Rejected => 'Your designer profile was not accepted',
            default => 'Please change your designer profile',
        });
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.profile-reviewed');
    }
}

<?php

namespace App\Models;

use App\Enums\OutboxStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** An email the site wrote, sent or not. The content is encrypted because it can hold password links. */
#[Fillable(['sender', 'recipient', 'subject', 'html', 'text', 'raw', 'status', 'error', 'sent_at'])]
class OutboxMessage extends Model
{
    protected function casts(): array
    {
        return [
            'status' => OutboxStatus::class,
            'html' => 'encrypted',
            'text' => 'encrypted',
            'raw' => 'encrypted',
            'sent_at' => 'datetime',
        ];
    }

    public function canBeSent(): bool
    {
        return $this->status !== OutboxStatus::Sent && $this->raw !== null;
    }

    /** Phone of the account this was written to, for WhatsApp. */
    public function phone(): ?string
    {
        return User::firstWhere('email', $this->recipient)?->phone;
    }
}

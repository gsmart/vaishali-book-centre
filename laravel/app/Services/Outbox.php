<?php

namespace App\Services;

use App\Enums\Feature;
use App\Enums\OutboxStatus;
use App\Models\OutboxMessage;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;
use Throwable;

/**
 * Every email goes through here (see App\Mail\Transport\OutboxTransport). It is stored first, then sent
 * with the mailer named in MAIL_MAILER. While email is off or not set up it waits in Admin > Outbox,
 * and a mail server problem never breaks the page that caused the email.
 */
class Outbox
{
    /** Mailers that only pretend to send. */
    private const NOT_REAL = ['log', 'array', null, ''];

    public function isSetUp(): bool
    {
        return ! in_array(config('mail.mailers.outbox.via'), self::NOT_REAL, true);
    }

    public function isSending(): bool
    {
        return $this->isSetUp() && Feature::Email->isOpen();
    }

    public function deliver(Email $email, Envelope $envelope): OutboxMessage
    {
        $message = OutboxMessage::create([
            'sender' => $envelope->getSender()->getAddress(),
            'recipient' => implode(',', array_map(fn (Address $to) => $to->getAddress(), $envelope->getRecipients())),
            'subject' => (string) $email->getSubject(),
            'html' => $email->getHtmlBody(),
            'text' => $email->getTextBody(),
            'raw' => $email->toString(),
            'status' => OutboxStatus::Waiting,
        ]);

        if ($this->isSending()) {
            $this->send($message);
        }

        return $message;
    }

    public function send(OutboxMessage $message): bool
    {
        $envelope = new Envelope(new Address($message->sender), array_map(fn (string $to) => new Address($to), explode(',', $message->recipient)));

        try {
            Mail::mailer(config('mail.mailers.outbox.via'))->getSymfonyTransport()->send(new RawMessage($message->raw), $envelope);
        } catch (Throwable $e) {
            report($e);
            $message->update(['status' => OutboxStatus::Failed, 'error' => str($e->getMessage())->limit(500)->toString()]);

            return false;
        }

        // The recipient has it now, so do not keep a working password link here.
        $message->update([
            'status' => OutboxStatus::Sent,
            'error' => null,
            'sent_at' => now(),
            'raw' => null,
            'html' => $this->withoutPasswordLinks($message->html),
            'text' => $this->withoutPasswordLinks($message->text),
        ]);

        return true;
    }

    private function withoutPasswordLinks(?string $body): ?string
    {
        return $body === null ? null : preg_replace('~/reset-password/[^\s"\'<>()\]]+~', '/reset-password/removed', $body);
    }
}

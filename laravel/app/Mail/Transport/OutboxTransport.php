<?php

namespace App\Mail\Transport;

use App\Services\Outbox;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;

/** Hands every email to App\Services\Outbox instead of sending it directly. */
class OutboxTransport implements TransportInterface
{
    public function __construct(private readonly Outbox $outbox) {}

    public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
    {
        $envelope ??= Envelope::create($message);

        if ($message instanceof Email) {
            $this->outbox->deliver($message, $envelope);
        }

        return new SentMessage($message, $envelope);
    }

    public function __toString(): string
    {
        return 'outbox';
    }
}

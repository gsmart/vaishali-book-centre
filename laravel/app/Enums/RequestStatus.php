<?php

namespace App\Enums;

/** Where a design request stands. App\Services\DesignRequests makes every change. */
enum RequestStatus: string
{
    case New = 'new';
    case Quoted = 'quoted';
    case Accepted = 'accepted';
    case Designing = 'designing';
    case Review = 'review';
    case Approved = 'approved';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Quoted => 'Quote sent',
            self::Accepted => 'Quote accepted',
            self::Designing => 'In design',
            self::Review => 'With customer',
            self::Approved => 'Design approved',
            self::Delivered => 'Delivered',
            self::Cancelled => 'Cancelled',
        };
    }

    /** What the customer reads on their page. */
    public function forCustomer(): string
    {
        return match ($this) {
            self::New => 'We have your request. We will check it, find a suitable designer and send you a quote.',
            self::Quoted => 'Your quote is ready. Please read it below.',
            self::Accepted => 'Thank you for accepting the quote. We will contact you about the payment and start the work after that.',
            self::Designing => 'Your design is being made. We will show it to you here.',
            self::Review => 'Your design is ready to look at. Approve it, or tell us what to change.',
            self::Approved => 'You approved the design. We are preparing the final files.',
            self::Delivered => 'Your files are ready.',
            self::Cancelled => 'This request is cancelled. Please contact us if you have a question.',
        };
    }

    /** What the designer reads on the job. */
    public function forDesigner(): string
    {
        return match ($this) {
            self::New, self::Quoted, self::Accepted => 'Not started yet. We will tell you when to begin.',
            self::Designing => 'Please make the design and upload it here.',
            self::Review => 'The customer is looking at the design.',
            self::Approved => 'The customer approved the design. Please upload the final files.',
            self::Delivered => 'Finished. Thank you.',
            self::Cancelled => 'Cancelled. Please stop work on it.',
        };
    }

    /** Position in the five steps on the customer's page. */
    public function step(): int
    {
        return match ($this) {
            self::New, self::Cancelled => 1,
            self::Quoted, self::Accepted => 2,
            self::Designing => 3,
            self::Review, self::Approved => 4,
            self::Delivered => 5,
        };
    }

    public function isClosed(): bool
    {
        return in_array($this, [self::Delivered, self::Cancelled], true);
    }
}

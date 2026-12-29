<?php

namespace App\Enums;

/** Buttons the team has on a design request. A customer can do some of them on their own page. */
enum RequestStep: string
{
    case Accept = 'accept';
    case Start = 'start';
    case Changes = 'changes';
    case Approve = 'approve';
    case Deliver = 'deliver';
    case Settle = 'settle';
    case Cancel = 'cancel';
    case Reopen = 'reopen';

    public function done(): string
    {
        return match ($this) {
            self::Accept => 'Quote marked as accepted.',
            self::Start => 'Work started.',
            self::Changes => 'Back in design.',
            self::Approve => 'Design marked as approved.',
            self::Deliver => 'Files released to the customer.',
            self::Settle => 'Designer marked as paid.',
            self::Cancel => 'Request cancelled.',
            self::Reopen => 'Request opened again.',
        };
    }

    /** Acting for the customer, or ending the work, always needs a reason in the history. */
    public function needsNote(): bool
    {
        return in_array($this, [self::Accept, self::Changes, self::Approve, self::Cancel], true);
    }
}

<?php

namespace App\Enums;

/**
 * State of a designer's working copy: draft -> waiting -> approved | changes | rejected.
 * What visitors see is the published copy, which only changes when the team approves.
 */
enum ProfileStatus: string
{
    case Draft = 'draft';
    case Waiting = 'waiting';
    case Changes = 'changes';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Not sent',
            self::Waiting => 'Waiting for approval',
            self::Changes => 'Changes needed',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
        };
    }

    /** Locked while the team is looking at it, and after a rejection. */
    public function editableByDesigner(): bool
    {
        return in_array($this, [self::Draft, self::Changes, self::Approved], true);
    }

    public function canBeSubmitted(): bool
    {
        return in_array($this, [self::Draft, self::Changes], true);
    }
}

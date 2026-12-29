<?php

namespace App\Enums;

/**
 * Review flow: draft -> submitted -> approved | rejected -> (revised) submitted.
 * Only approved designs will ever be shown publicly.
 */
enum DesignStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** Statuses in which a designer may still edit their own design. */
    public function editableByDesigner(): bool
    {
        return in_array($this, [self::Draft, self::Rejected], true);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** One line of a conversation. Customer and designer each talk to VBC and never see the other thread. */
#[Fillable(['thread', 'from_team', 'user_id', 'body'])]
class DesignRequestMessage extends Model
{
    public const CUSTOMER = 'customer';

    public const DESIGNER = 'designer';

    protected function casts(): array
    {
        return ['from_team' => 'boolean'];
    }
}

<?php

namespace App\Services;

use App\Models\AccessGrant;
use App\Models\Activity;
use Illuminate\Support\Carbon;

/** Changes the team makes to a customer's access. The reason is kept in the activity log. */
class AccessGrants
{
    public function changeEnd(AccessGrant $grant, Carbon $end, string $note): void
    {
        $old = $grant->ends_at->local('d M Y');
        $grant->forceFill(['ends_at' => $end])->save();
        $this->log($grant, "Access until {$end->local('d M Y')} instead of {$old}", $note);
    }

    public function stop(AccessGrant $grant, string $note): void
    {
        $grant->forceFill(['revoked_at' => now()])->save();
        $this->log($grant, 'Access stopped', $note);
    }

    public function resume(AccessGrant $grant, string $note): void
    {
        $grant->forceFill(['revoked_at' => null])->save();
        $this->log($grant, 'Access opened again', $note);
    }

    private function log(AccessGrant $grant, string $what, string $note): void
    {
        Activity::record("{$grant->order->code()}: {$what}", $grant->order, $note);
    }
}

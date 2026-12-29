<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Mail\AccountInvitation;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/** Accounts managed by the team. Every change is written to the activity log. */
class Accounts
{
    /** @param  array<string, mixed>  $data  see UserRequest::accountData() */
    public function create(array $data, User $by): User
    {
        return DB::transaction(function () use ($data, $by) {
            $user = new User;
            // Nobody knows this password: the person chooses their own with the link.
            $user->forceFill($data + ['password' => Str::random(40), 'created_by' => $by->id])->save();
            Activity::record("Created {$this->describe($user)}", $user);

            return $user;
        });
    }

    /** @param  array<string, mixed>  $data */
    public function update(User $user, array $data, ?string $note = null): void
    {
        DB::transaction(function () use ($user, $data, $note) {
            $user->forceFill($data);
            $changed = array_keys($user->getDirty());
            $user->save();

            if ($changed) {
                Activity::record("Changed {$this->describe($user)}: ".implode(', ', $changed), $user, $note);
            }
        });
    }

    public function changeStatus(User $user, AccountStatus $status, ?string $note = null): void
    {
        DB::transaction(function () use ($user, $status, $note) {
            $user->forceFill(['status' => $status])->save();
            Activity::record(($status === AccountStatus::Active ? 'Reactivated ' : 'Suspended ').$this->describe($user), $user, $note);
        });
    }

    /** Makes and emails a link to choose a password. Any earlier link from the team stops working. */
    public function passwordLink(User $user): string
    {
        $token = Password::broker('invitations')->createToken($user);
        $url = route('password.reset', ['token' => $token, 'email' => $user->email, 'invite' => 1]);

        Mail::to($user->email)->send(new AccountInvitation($user, $url));
        Activity::record("Made a password link for {$this->describe($user)}", $user);

        return $url;
    }

    /** Why this person cannot delete their own account, or null when they can. */
    public function reasonToKeep(User $user): ?string
    {
        return match (true) {
            $user->isAdmin() && User::active()->where('role', Role::Admin)->count() <= 1 => 'You are the only owner. Make someone else an owner first.',
            $user->designs()->exists() => 'Your account has designs, so it cannot be deleted here. Please contact us.',
            $user->designerProfile?->jobs()->exists() => 'Your account has design jobs, so it cannot be deleted here. Please contact us.',
            $user->orders()->exists() => 'Your account has orders, so it cannot be deleted here. Please contact us.',
            default => null,
        };
    }

    private function describe(User $user): string
    {
        return strtolower($user->role->label())." account {$user->name} ({$user->email})";
    }
}

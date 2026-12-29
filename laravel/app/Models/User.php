<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\AccountStatus;
use App\Enums\Permission;
use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/** permissions, status and created_by are not mass assignable: only App\Services\Accounts sets them. */
#[Fillable(['name', 'email', 'phone', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $attributes = ['status' => 'active'];

    protected static function booted(): void
    {
        static::saved(fn (User $user) => $user->role === Role::Designer && $user->designerProfile()->firstOrCreate());
        // Through the model, so its photos are deleted too.
        static::deleting(fn (User $user) => $user->designerProfile?->delete());
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'permissions' => AsEnumCollection::of(Permission::class),
            'status' => AccountStatus::class,
        ];
    }

    public function hasRole(Role ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    /** Works for VBC: the owner or staff. */
    public function isTeam(): bool
    {
        return $this->hasRole(Role::Admin, Role::Staff);
    }

    /** Has at least one of these areas. The owner has all of them. */
    public function hasPermission(Permission ...$permissions): bool
    {
        return $this->isAdmin()
            || ($this->role === Role::Staff && collect($permissions)->contains(fn ($p) => (bool) $this->permissions?->contains($p)));
    }

    public function isSuspended(): bool
    {
        return $this->status === AccountStatus::Suspended;
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('status', AccountStatus::Active);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(self::class, 'created_by');
    }

    /** Designers only; made together with the account. */
    public function designerProfile(): HasOne
    {
        return $this->hasOne(DesignerProfile::class);
    }

    public function designRequests(): HasMany
    {
        return $this->hasMany(DesignRequest::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function accessGrants(): HasMany
    {
        return $this->hasMany(AccessGrant::class);
    }

    /** Shown on pages this account reads. Says nothing about the person. */
    public function accountCode(): string
    {
        return sprintf('VBC-C%04d', $this->id);
    }

    public function designs(): HasMany
    {
        return $this->hasMany(Design::class, 'designer_id');
    }
}

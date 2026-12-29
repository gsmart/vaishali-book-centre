<?php

namespace App\Services;

use App\Enums\Permission;
use App\Enums\PlanScope;
use App\Models\AccessGrant;
use App\Models\AccessPlan;
use App\Models\DigitalTitle;
use App\Models\User;
use Illuminate\Support\Collection;

/** Who may read what. Checked for every page, so a stopped or expired access works at once. */
class Library
{
    /** @var array<int, Collection<int, AccessGrant>> */
    private array $grants = [];

    public function canRead(?User $user, DigitalTitle $title): bool
    {
        if ($user?->hasPermission(Permission::Catalogues) && $title->pages_ready) {
            return true;
        }

        return $title->isPublished() && ($title->is_free || ($user && $this->grantFor($user, $title)));
    }

    public function canReadPage(?User $user, DigitalTitle $title, int $page): bool
    {
        return $page >= 1 && $page <= $title->pages_ready
            && ($this->canRead($user, $title) || ($title->isPublished() && in_array($page, $title->previewPageNumbers(), true)));
    }

    /** The access that opens this title for the longest time: bought itself, or through a plan. */
    public function grantFor(User $user, DigitalTitle $title): ?AccessGrant
    {
        return $this->current($user)->first(fn (AccessGrant $grant) => $this->opens($grant, $title));
    }

    /** May see the members-only designs. */
    public function hasVault(?User $user): bool
    {
        return $user !== null && ($user->isTeam()
            || $this->current($user)->contains(fn (AccessGrant $grant) => $grant->item instanceof AccessPlan && $grant->item->opensVault()));
    }

    /** @return Collection<int, DigitalTitle> everything this customer can read now, except the free archives */
    public function titles(User $user): Collection
    {
        return DigitalTitle::published()->with('category')->where('is_free', false)->orderBy('title')->get()
            ->filter(fn (DigitalTitle $title) => (bool) $this->grantFor($user, $title))->values();
    }

    private function opens(AccessGrant $grant, DigitalTitle $title): bool
    {
        $item = $grant->item;

        return match (true) {
            $title->is_free => false,
            $item instanceof DigitalTitle => $item->is($title),
            $item instanceof AccessPlan => $item->scope === PlanScope::Library
                || ($item->scope === PlanScope::Collection && $title->category_id
                    && in_array($item->category_id, [$title->category_id, $title->category?->parent_id], true)),
            default => false,
        };
    }

    /** @return Collection<int, AccessGrant> latest end first */
    private function current(User $user): Collection
    {
        $this->grants[$user->id] ??= AccessGrant::where('user_id', $user->id)->whereNull('revoked_at')->with('item')->orderByDesc('ends_at')->get();

        return $this->grants[$user->id]->filter(fn (AccessGrant $grant) => $grant->isCurrent());
    }
}

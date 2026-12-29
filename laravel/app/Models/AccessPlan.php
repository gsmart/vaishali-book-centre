<?php

namespace App\Models;

use App\Contracts\Sellable;
use App\Enums\PlanScope;
use App\Models\Concerns\HasCategory;
use Database\Factories\AccessPlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** A collection pass, library subscription or Design Vault membership. */
#[Fillable(['name', 'description', 'scope', 'category_id', 'includes_vault', 'price_paise', 'months', 'is_active', 'sort_order'])]
class AccessPlan extends Model implements Sellable
{
    /** @use HasFactory<AccessPlanFactory> */
    use HasCategory, HasFactory;

    protected $attributes = ['includes_vault' => false, 'is_active' => false, 'sort_order' => 0];

    protected function casts(): array
    {
        return [
            'scope' => PlanScope::class,
            'includes_vault' => 'boolean',
            'price_paise' => 'integer',
            'months' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function orders(): MorphMany
    {
        return $this->morphMany(Order::class, 'item');
    }

    public function scopeOnSale(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort_order')->orderBy('price_paise');
    }

    public function opensVault(): bool
    {
        return $this->includes_vault || $this->scope === PlanScope::Vault;
    }

    /** @return array<int, string> */
    public function benefits(): array
    {
        return array_values(array_filter([
            match ($this->scope) {
                PlanScope::Library => 'Read all digital catalogues',
                PlanScope::Collection => "Read all {$this->category?->name} digital catalogues",
                PlanScope::Vault => null,
            },
            $this->opensVault() ? 'See the members-only designs in the Design Vault' : null,
        ]));
    }

    public function saleName(): string
    {
        return $this->name;
    }

    public function isForSale(): bool
    {
        return $this->is_active;
    }
}

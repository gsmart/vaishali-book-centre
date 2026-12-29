<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/** Search by name or code. */
trait Searchable
{
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term !== '') {
            $query->whereAny([$this->nameColumn(), 'code'], 'like', "%{$term}%");
        }
    }

    protected function nameColumn(): string
    {
        return 'title';
    }

    public function displayName(): string
    {
        return $this->{$this->nameColumn()};
    }
}

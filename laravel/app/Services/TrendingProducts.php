<?php

namespace App\Services;

use App\Contracts\Product;
use App\Enums\ProductType;
use App\Models\TrendingProduct;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Trending Products on the home page: the owner's picks, or an automatic choice while there are none. */
class TrendingProducts
{
    /** Two rows on the home page. */
    public const MAX = 8;

    private const AUTOMATIC = 4;

    /** @return Collection<int, Product> */
    public function forHome(): Collection
    {
        $picked = TrendingProduct::visible()->ordered()->with('product')->get()->pluck('product');

        return $picked->isNotEmpty() ? $picked : $this->automatic();
    }

    /**
     * Take turns: best design, box, catalogue, then the second best of each. Empty types are skipped.
     *
     * @return Collection<int, Product>
     */
    public function automatic(): Collection
    {
        $lists = array_map(
            fn (ProductType $type) => $type->published()->take(self::AUTOMATIC)->get(),
            [ProductType::Design, ProductType::Box, ProductType::Catalogue],
        );

        return collect(range(0, self::AUTOMATIC - 1))
            ->flatMap(fn (int $place) => array_map(fn (Collection $list) => $list->get($place), $lists))
            ->filter()->take(self::AUTOMATIC)->values();
    }

    public function isFull(): bool
    {
        return TrendingProduct::count() >= self::MAX;
    }

    public function add(Product&Model $product): void
    {
        $product->trending()->firstOrCreate([], ['position' => TrendingProduct::max('position') + 1]);
    }

    /** Move one place up (-1) or down (+1). At either end nothing happens. */
    public function move(TrendingProduct $item, int $step): void
    {
        DB::transaction(function () use ($item, $step) {
            $ids = TrendingProduct::ordered()->lockForUpdate()->pluck('id')->all();
            $from = array_search($item->id, $ids, true);
            $to = $from + $step;

            if (isset($ids[$to])) {
                [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];
                foreach ($ids as $position => $id) {
                    TrendingProduct::whereKey($id)->update(['position' => $position + 1]);
                }
            }
        });
    }
}

<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Box;
use App\Models\Catalogue;
use App\Models\Design;
use Illuminate\View\View;

/** Home page. */
class PageController extends Controller
{
    private const TRENDING = 4;

    public function home(): View
    {
        $product = fn (Design|Catalogue $p) => ['name' => $p->title, 'url' => $p->url(), 'image' => $p->previewUrl()];

        $lists = [
            Design::published()->ranked()->take(self::TRENDING)->get()->map($product),
            Box::active()->whereHas('category', fn ($q) => $q->active())
                ->orderByDesc('is_featured')->latest()->take(self::TRENDING)->get()
                ->map(fn (Box $b) => ['name' => $b->name, 'url' => route('boxes.show', $b), 'image' => $b->imageUrl()]),
            Catalogue::published()->ranked()->take(self::TRENDING)->get()->map($product),
        ];

        // Take turns: best design, box, catalogue, then the second best of each. Empty lists are skipped.
        $trending = collect(range(0, self::TRENDING - 1))
            ->flatMap(fn (int $i) => array_map(fn ($list) => $list->get($i), $lists))
            ->filter()->take(self::TRENDING);

        return view('site.home', compact('trending'));
    }
}

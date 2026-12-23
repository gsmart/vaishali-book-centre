<?php

namespace App\Http\Controllers\Site;

use App\Enums\CategoryType;
use App\Http\Controllers\Controller;
use App\Models\Box;
use App\Models\Category;
use App\Models\Design;
use Illuminate\View\View;

/** Home page and the catalogue sample pages. */
class PageController extends Controller
{
    public function home(): View
    {
        $designs = Design::published()->orderByDesc('is_featured')->latest()->take(8)->get()
            ->map(fn (Design $d) => ['name' => $d->title, 'url' => route('designs.show', $d->slug), 'image' => $d->previewUrl()]);

        $boxes = Box::active()->whereHas('category', fn ($q) => $q->active())
            ->orderByDesc('is_featured')->latest()->take(8 - min(4, $designs->count()))->get()
            ->map(fn (Box $b) => ['name' => $b->name, 'url' => route('boxes.show', $b), 'image' => $b->imageUrl()]);

        // Half and half when there is enough of both, otherwise fill up with what exists.
        $trending = $designs->take(8 - min(4, $boxes->count()))->toBase()->merge($boxes)->take(8);

        $categories = Category::ofType(CategoryType::Design)->active()->ordered()
            ->whereHas('designs', fn ($q) => $q->approved())
            ->with(['designs' => fn ($q) => $q->approved()->latest()])
            ->get()
            ->each(fn (Category $c) => $c->cover = $c->designs->first(fn (Design $d) => filled($d->preview_image), $c->designs->first())->previewUrl());

        return view('site.home', compact('trending', 'categories'));
    }

    public function catalogue(): View
    {
        return view('site.catalogue.index', ['covers' => config('vbc.catalogue_covers')]);
    }

    public function catalogueShow(int $number): View
    {
        $cover = config('vbc.catalogue_covers')[$number - 1] ?? abort(404);

        $images = [asset('theme/media/catalogue-downloads/'.$cover)];
        foreach (config('vbc.catalogue_sample_pages') as $page) {
            $images[] = asset("theme/media/product/jewellery{$page}.webp");
        }

        return view('site.catalogue.show', compact('number', 'images'));
    }
}

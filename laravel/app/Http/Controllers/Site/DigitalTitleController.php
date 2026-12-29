<?php

namespace App\Http\Controllers\Site;

use App\Enums\CategoryType;
use App\Enums\Feature;
use App\Http\Controllers\Controller;
use App\Models\AccessPlan;
use App\Models\Category;
use App\Models\DigitalTitle;
use App\Services\Library;
use App\Support\PrivateFiles;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** Digital catalogues, free Archives and the plans that open more than one title. */
class DigitalTitleController extends Controller
{
    public function index(Request $request): View
    {
        $collections = Category::ofType(CategoryType::Title)->active()->whereHas('digitalTitles', fn ($q) => $q->published()->where('is_free', false))->ordered()->get();
        $collection = $collections->firstWhere('slug', $request->query('collection'));

        return view('site.digital.index', [
            'titles' => DigitalTitle::published()->where('is_free', false)->when($collection, fn ($q) => $q->inCategory($collection))
                ->orderByDesc('id')->cursorPaginate(12)->withQueryString(),
            'collections' => $collections,
            'collection' => $collection,
        ]);
    }

    public function show(Request $request, string $slug, Library $library): View
    {
        $title = DigitalTitle::published()->with(['category', 'catalogue'])->where('slug', $slug)->firstOrFail();

        return view('site.digital.show', [
            'title' => $title,
            'canRead' => $library->canRead($request->user(), $title),
            'grant' => $request->user() ? $library->grantFor($request->user(), $title) : null,
            'plans' => AccessPlan::onSale()->with('category')->get()->filter(fn (AccessPlan $plan) => match ($plan->scope->value) {
                'library' => true,
                'collection' => $title->category_id && in_array($plan->category_id, [$title->category_id, $title->category?->parent_id], true),
                default => false,
            }),
        ]);
    }

    /** Covers are public, but only of titles that are on the site; the team sees all of them. */
    public function cover(Request $request, string $slug): Response
    {
        $title = DigitalTitle::where('slug', $slug)->firstOrFail();
        abort_unless($title->isPublished() || $request->user()?->can('update', $title), 404);
        $cover = $title->page_folder ? PrivateFiles::get($title->coverPath()) : null;
        abort_unless($cover, 404);

        return response($cover, 200, ['Content-Type' => 'image/webp', 'Cache-Control' => 'private, max-age=86400', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function archive(): View
    {
        return Feature::DigitalLibrary->isOpen()
            ? view('site.digital.archive', ['titles' => DigitalTitle::published()->where('is_free', true)->orderBy('title')->cursorPaginate(12)])
            : view('site.coming-soon', ['title' => 'Archive']);
    }

    public function plans(): View
    {
        $plans = Feature::DigitalLibrary->isOpen() ? AccessPlan::onSale()->with('category')->get() : collect();

        return $plans->isNotEmpty() ? view('site.digital.plans', compact('plans')) : view('site.coming-soon', ['title' => 'Subscription']);
    }
}

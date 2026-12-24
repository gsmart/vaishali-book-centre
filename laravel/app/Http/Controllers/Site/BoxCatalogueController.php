<?php

namespace App\Http\Controllers\Site;

use App\Enums\CategoryType;
use App\Http\Controllers\Controller;
use App\Models\Box;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Public jewellery box catalogue. Boxes end at an enquiry: no cart or payment. */
class BoxCatalogueController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Category::ofType(CategoryType::Box)->active()->ordered()->get();
        $category = $categories->firstWhere('slug', $request->query('category'));

        $boxes = Box::query()
            ->active()
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->when($category, fn ($q) => $q->where(fn ($q) => $q
                ->where('category_id', $category->id)
                ->orWhereIn('category_id', $category->children()->pluck('id'))))
            ->when($request->query('q'), function ($q, $term) {
                $q->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%"));
            })
            ->orderByDesc('is_featured')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->cursorPaginate(12)
            ->withQueryString();

        return view('site.boxes.index', compact('boxes', 'categories', 'category'));
    }

    public function show(Box $box): View
    {
        abort_unless($box->is_active && $box->category?->is_active, 404);

        $related = Box::active()
            ->where('category_id', $box->category_id)
            ->whereKeyNot($box->id)
            ->latest()
            ->take(4)
            ->get();

        return view('site.boxes.show', compact('box', 'related'));
    }
}

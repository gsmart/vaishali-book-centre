<?php

namespace App\Http\Controllers\Site;

use App\Enums\CategoryType;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Design;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Public jewellery designs: approved ones only, shown by their watermarked preview. */
class DesignCatalogueController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Category::ofType(CategoryType::Design)->active()->ordered()
            ->withCount(['designs' => fn ($q) => $q->approved()])
            ->get();
        $category = $categories->firstWhere('slug', $request->query('category'));
        $term = $request->string('q')->trim()->toString();

        $designs = Design::published()
            ->when($category, fn ($q) => $q->where(fn ($q) => $q
                ->where('category_id', $category->id)
                ->orWhereIn('category_id', $category->children()->pluck('id'))))
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('title', 'like', "%{$term}%")
                ->orWhere('code', 'like', "%{$term}%")))
            ->orderByDesc('is_featured')
            ->latest()
            ->paginate(24)
            ->withQueryString();

        return view('site.designs.index', compact('designs', 'categories', 'category', 'term'));
    }

    public function show(string $slug): View
    {
        $design = Design::published()->with('category.parent')->where('slug', $slug)->firstOrFail();

        $related = Design::published()
            ->where('category_id', $design->category_id)
            ->whereKeyNot($design->id)
            ->latest()
            ->take(4)
            ->get();

        return view('site.designs.show', compact('design', 'related'));
    }
}

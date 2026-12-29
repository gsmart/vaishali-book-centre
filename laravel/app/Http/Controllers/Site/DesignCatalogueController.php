<?php

namespace App\Http\Controllers\Site;

use App\Enums\CategoryType;
use App\Enums\Feature;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Design;
use App\Models\DesignerProfile;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Public jewellery designs: approved ones only, shown by their watermarked preview, best ranked first. */
class DesignCatalogueController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Category::ofType(CategoryType::Design)->active()->ordered()
            ->withCount(['designs' => fn ($q) => $q->published()])
            ->get();
        $category = $categories->firstWhere('slug', $request->query('category'));
        $term = $request->string('q')->trim()->toString();

        $designs = Design::published()
            ->when($category, fn ($q) => $q->inCategory($category))
            ->search($term)
            ->ranked()
            ->cursorPaginate(12)
            ->withQueryString();

        return view('site.designs.index', compact('designs', 'categories', 'category', 'term') + [
            'section' => $this->section(),
            // Told about, never shown, until the visitor has a membership.
            'membersOnly' => Design::listed()->when($category, fn ($q) => $q->inCategory($category))->search($term)->count()
                - Design::published()->when($category, fn ($q) => $q->inCategory($category))->search($term)->count(),
        ]);
    }

    public function show(string $slug): View
    {
        $design = Design::published()->with('category.parent')->where('slug', $slug)->firstOrFail();

        $related = Design::published()
            ->where('category_id', $design->category_id)
            ->whereKeyNot($design->id)
            ->ranked()
            ->take(4)
            ->get();

        return view('site.designs.show', compact('design', 'related') + [
            'section' => $this->section(),
            'designer' => Feature::DesignersGallery->isOpen() ? DesignerProfile::visible()->firstWhere('user_id', $design->designer_id)?->publicVersion() : null,
        ]);
    }

    private function section(): string
    {
        return Feature::DesignersGallery->isListed() ? 'Design Vault' : 'Jewel Designs';
    }
}

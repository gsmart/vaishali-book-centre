<?php

namespace App\Http\Controllers\Site;

use App\Enums\CategoryType;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Design;
use App\Models\DesignerProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Design Showcase: approved designer profiles. Only the published copy is ever shown. */
class DesignerController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Category::ofType(CategoryType::Design)->active()->whereNull('parent_id')->ordered()->get();
        $filters = [
            'type' => $categories->firstWhere('slug', $request->query('type'))?->slug,
            'style' => $this->known('design_styles', $request->query('style')),
            'skill' => $this->known('designer_skills', $request->query('skill')),
        ];

        $designers = DesignerProfile::visible()
            ->when($filters['type'], fn ($q, $slug) => $q->whereJsonContains('published->jewellery_types', $categories->firstWhere('slug', $slug)->id))
            ->when($filters['style'], fn ($q, $style) => $q->whereJsonContains('published->styles', $style))
            ->when($filters['skill'], fn ($q, $skill) => $q->whereJsonContains('published->skills', $skill))
            ->orderByDesc('published_at')->orderByDesc('id')
            ->cursorPaginate(12)
            ->withQueryString()
            ->through(fn (DesignerProfile $profile) => $profile->publicVersion());

        return view('site.designers.index', compact('designers', 'categories', 'filters'));
    }

    public function show(string $slug): View
    {
        $profile = DesignerProfile::visible()->findOrFail((int) Str::afterLast($slug, '-'));
        abort_unless($profile->slug() === $slug, 404);

        return view('site.designers.show', [
            'profile' => $profile->publicVersion(),
            'categories' => Category::findMany($profile->published['jewellery_types'] ?? []),
            'designs' => Design::published()->where('designer_id', $profile->user_id)->ranked()->take(8)->get(),
        ]);
    }

    private function known(string $list, mixed $value): ?string
    {
        return is_string($value) && array_key_exists($value, config("vbc.{$list}")) ? $value : null;
    }
}

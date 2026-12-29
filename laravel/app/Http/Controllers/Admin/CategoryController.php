<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CategoryType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Category::class);

        $types = $this->manageableTypes($request);
        $type = CategoryType::tryFrom((string) $request->query('type'));
        $type = in_array($type, $types, true) ? $type : $types[0];

        $categories = Category::ofType($type)
            ->with('parent')
            ->withCount(match ($type) {
                CategoryType::Design => 'designs as items_count',
                CategoryType::Box => 'boxes as items_count',
                CategoryType::Title => 'digitalTitles as items_count',
            })
            ->ordered()
            ->paginate(25)
            ->withQueryString();

        return view('admin.categories.index', compact('categories', 'type', 'types'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('viewAny', Category::class);

        $types = $this->manageableTypes($request);
        $type = CategoryType::tryFrom((string) $request->query('type'));
        $type = in_array($type, $types, true) ? $type : $types[0];

        return view('admin.categories.form', [
            'category' => new Category(['type' => $type, 'is_active' => true]),
            'types' => $types,
            'parents' => $this->parentOptions($type),
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $category = new Category($request->categoryData());
        $category->type = CategoryType::from($request->input('type'));
        $category->save();

        return redirect()
            ->route('admin.categories.index', ['type' => $category->type->value])
            ->with('status', "Category \"{$category->name}\" created.");
    }

    public function edit(Category $category): View
    {
        Gate::authorize('update', $category);

        return view('admin.categories.form', [
            'category' => $category,
            'types' => [$category->type],
            'parents' => $this->parentOptions($category->type, $category),
        ]);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->categoryData());

        return redirect()
            ->route('admin.categories.index', ['type' => $category->type->value])
            ->with('status', "Category \"{$category->name}\" updated.");
    }

    public function destroy(Category $category): RedirectResponse
    {
        Gate::authorize('delete', $category);

        if ($category->designs()->exists() || $category->boxes()->exists() || $category->digitalTitles()->exists() || $category->accessPlans()->exists()) {
            return back()->with('error', 'This category still has items. Move or delete them first.');
        }

        $category->delete();

        return redirect()
            ->route('admin.categories.index', ['type' => $category->type->value])
            ->with('status', "Category \"{$category->name}\" deleted.");
    }

    /** @return array<int, CategoryType> */
    private function manageableTypes(Request $request): array
    {
        return array_values(array_filter(
            CategoryType::cases(),
            fn (CategoryType $type) => $request->user()->can('create', [Category::class, $type]),
        ));
    }

    private function parentOptions(CategoryType $type, ?Category $except = null)
    {
        return Category::ofType($type)
            ->whereNull('parent_id')
            ->when($except, fn ($q) => $q->whereKeyNot($except->id))
            ->ordered()
            ->get();
    }
}

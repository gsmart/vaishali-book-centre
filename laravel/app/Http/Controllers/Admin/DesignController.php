<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CategoryType;
use App\Enums\DesignStatus;
use App\Http\Controllers\Admin\Concerns\SavesProducts;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DesignRequest;
use App\Models\Category;
use App\Models\Design;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DesignController extends Controller
{
    use SavesProducts;

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Design::class);

        $user = $request->user();
        $status = DesignStatus::tryFrom((string) $request->query('status'));

        $designs = Design::query()
            ->with(['category', 'designer'])
            // Designers only ever see their own designs.
            ->when(! $user->isAdmin(), fn ($q) => $q->ownedBy($user))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($request->query('q'), function ($q, $term) {
                $q->where(fn ($q) => $q->where('title', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%"));
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.designs.index', compact('designs', 'status'));
    }

    public function create(): View
    {
        Gate::authorize('create', Design::class);

        return view('admin.designs.form', [
            'design' => new Design,
            'categories' => $this->categories(),
            'designTypes' => $this->designTypeOptions(),
        ]);
    }

    public function store(DesignRequest $request): RedirectResponse
    {
        $user = $request->user();

        $design = new Design($request->designData());
        // Ownership is always the signed-in user, never taken from the form.
        $design->designer_id = $user->id;
        $design->status = $user->isAdmin()
            ? ($request->enum('status', DesignStatus::class) ?? DesignStatus::Approved)
            : DesignStatus::Draft;

        $this->saveProduct($design, $request, 'designs/previews', 'VBC-D-%04d');

        return redirect()->route('admin.designs.show', $design)->with('status', 'Design saved.');
    }

    public function show(Design $design): View
    {
        Gate::authorize('view', $design);

        $design->load(['category', 'designer', 'designTypes', 'images']);

        return view('admin.designs.show', compact('design'));
    }

    public function edit(Design $design): View
    {
        Gate::authorize('update', $design);

        return view('admin.designs.form', [
            'design' => $design,
            'categories' => $this->categories(),
            'designTypes' => $this->designTypeOptions($design),
        ]);
    }

    public function update(DesignRequest $request, Design $design): RedirectResponse
    {
        $design->fill($request->designData());

        if ($request->user()->isAdmin() && $request->filled('status')) {
            $design->status = $request->enum('status', DesignStatus::class);
        }

        $this->saveProduct($design, $request, 'designs/previews', 'VBC-D-%04d');

        return redirect()->route('admin.designs.show', $design)->with('status', 'Design updated.');
    }

    public function destroy(Design $design): RedirectResponse
    {
        Gate::authorize('delete', $design);

        $design->delete();

        return redirect()->route('admin.designs.index')->with('status', 'Design deleted.');
    }

    private function categories()
    {
        return Category::ofType(CategoryType::Design)->active()->with('parent')->ordered()->get();
    }
}

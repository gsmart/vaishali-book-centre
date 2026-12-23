<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CategoryType;
use App\Enums\DesignStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DesignRequest;
use App\Models\Category;
use App\Models\Design;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class DesignController extends Controller
{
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
        $design->code = $design->code ?: 'TMP-'.uniqid();

        if ($request->hasFile('preview_image')) {
            $design->preview_image = $request->file('preview_image')->store('designs/previews', config('filesystems.uploads'));
        }

        $design->save();

        if (str_starts_with($design->code, 'TMP-')) {
            $design->forceFill(['code' => sprintf('VBC-D-%04d', $design->id)])->save();
        }

        return redirect()->route('admin.designs.show', $design)->with('status', 'Design saved.');
    }

    public function show(Design $design): View
    {
        Gate::authorize('view', $design);

        $design->load(['category', 'designer']);

        return view('admin.designs.show', compact('design'));
    }

    public function edit(Design $design): View
    {
        Gate::authorize('update', $design);

        return view('admin.designs.form', [
            'design' => $design,
            'categories' => $this->categories(),
        ]);
    }

    public function update(DesignRequest $request, Design $design): RedirectResponse
    {
        $design->fill($request->designData());

        if ($request->user()->isAdmin() && $request->filled('status')) {
            $design->status = $request->enum('status', DesignStatus::class);
        }

        if ($request->hasFile('preview_image')) {
            $old = $design->preview_image;
            $design->preview_image = $request->file('preview_image')->store('designs/previews', config('filesystems.uploads'));
            if ($old) {
                Storage::disk(config('filesystems.uploads'))->delete($old);
            }
        }

        $design->save();

        return redirect()->route('admin.designs.show', $design)->with('status', 'Design updated.');
    }

    public function destroy(Design $design): RedirectResponse
    {
        Gate::authorize('delete', $design);

        if ($design->preview_image) {
            Storage::disk(config('filesystems.uploads'))->delete($design->preview_image);
        }

        $design->delete();

        return redirect()->route('admin.designs.index')->with('status', 'Design deleted.');
    }

    private function categories()
    {
        return Category::ofType(CategoryType::Design)->active()->with('parent')->ordered()->get();
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CategoryType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BoxRequest;
use App\Models\Box;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class BoxController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Box::class);

        $boxes = Box::query()
            ->with('category')
            ->withCount('enquiries')
            ->when($request->query('category'), fn ($q, $id) => $q->where('category_id', $id))
            ->when($request->query('q'), function ($q, $term) {
                $q->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%"));
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.boxes.index', [
            'boxes' => $boxes,
            'categories' => $this->categories(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Box::class);

        return view('admin.boxes.form', [
            'box' => new Box(['is_active' => true]),
            'categories' => $this->categories(),
        ]);
    }

    public function store(BoxRequest $request): RedirectResponse
    {
        $box = new Box($request->boxData());
        $box->code = $box->code ?: 'TMP-'.uniqid();

        if ($request->hasFile('image')) {
            $box->image = $request->file('image')->store('boxes', config('filesystems.uploads'));
        }

        $box->save();

        if (str_starts_with($box->code, 'TMP-')) {
            $box->forceFill(['code' => sprintf('VBC-B-%04d', $box->id)])->save();
        }

        return redirect()->route('admin.boxes.index')->with('status', "Box \"{$box->name}\" created.");
    }

    public function edit(Box $box): View
    {
        Gate::authorize('update', $box);

        return view('admin.boxes.form', [
            'box' => $box,
            'categories' => $this->categories(),
        ]);
    }

    public function update(BoxRequest $request, Box $box): RedirectResponse
    {
        $box->fill($request->boxData());

        if ($request->hasFile('image')) {
            $old = $box->image;
            $box->image = $request->file('image')->store('boxes', config('filesystems.uploads'));
            if ($old) {
                Storage::disk(config('filesystems.uploads'))->delete($old);
            }
        }

        $box->save();

        return redirect()->route('admin.boxes.index')->with('status', "Box \"{$box->name}\" updated.");
    }

    public function destroy(Box $box): RedirectResponse
    {
        Gate::authorize('delete', $box);

        if ($box->image) {
            Storage::disk(config('filesystems.uploads'))->delete($box->image);
        }

        // Enquiries keep their box_code snapshot; box_id is set to null by the foreign key.
        $box->delete();

        return redirect()->route('admin.boxes.index')->with('status', "Box \"{$box->name}\" deleted.");
    }

    private function categories()
    {
        return Category::ofType(CategoryType::Box)->with('parent')->ordered()->get();
    }
}

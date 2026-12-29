<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CategoryType;
use App\Enums\ProfileStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DesignerProfileRequest;
use App\Models\Activity;
use App\Models\Category;
use App\Models\DesignerProfile;
use App\Services\DesignerProfiles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DesignerProfileController extends Controller
{
    /** The team gets the list; a designer goes straight to their own profile. */
    public function index(Request $request): View|RedirectResponse
    {
        Gate::authorize('viewAny', DesignerProfile::class);

        if ($own = $request->user()->designerProfile) {
            return redirect()->route('admin.designers.show', $own);
        }

        $status = ProfileStatus::tryFrom((string) $request->query('status'));
        $term = $request->string('q')->trim()->toString();

        $profiles = DesignerProfile::with('user')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->whereAny(['display_name', 'specialisation'], 'like', "%{$term}%")
                ->orWhereHas('user', fn ($q) => $q->whereAny(['name', 'email', 'phone'], 'like', "%{$term}%"))))
            // Those waiting for a decision first, the longest waiting on top.
            ->orderByRaw("case when status = 'waiting' then 0 else 1 end")->orderBy('submitted_at')->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.designers.index', compact('profiles', 'status'));
    }

    public function show(Request $request, DesignerProfile $designer): View
    {
        Gate::authorize('view', $designer);

        return view('admin.designers.show', [
            'profile' => $designer->load('user'),
            'categories' => $this->categories(),
            'activities' => $request->user()->isTeam()
                ? Activity::whereMorphedTo('subject', $designer->user)->latest('id')->take(10)->get()
                : collect(),
        ]);
    }

    public function edit(DesignerProfile $designer): View
    {
        Gate::authorize('update', $designer);

        return view('admin.designers.form', ['profile' => $designer->load('user'), 'categories' => $this->categories()]);
    }

    public function update(DesignerProfileRequest $request, DesignerProfile $designer, DesignerProfiles $profiles): RedirectResponse
    {
        $profiles->save($designer, $request->profileData(), $request->photos(), $request->validated('remove_photos') ?? [], $request->user());

        return redirect()->route('admin.designers.show', $designer)->with('status', 'Profile saved.');
    }

    private function categories()
    {
        return Category::ofType(CategoryType::Design)->active()->whereNull('parent_id')->ordered()->get();
    }
}

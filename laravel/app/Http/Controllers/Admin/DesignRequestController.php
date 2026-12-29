<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CategoryType;
use App\Enums\RequestStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCounterRequestRequest;
use App\Models\Activity;
use App\Models\Category;
use App\Models\DesignerProfile;
use App\Models\DesignRequest;
use App\Models\DesignRequestMessage;
use App\Services\DesignRequests;
use App\Support\QuoteDefaults;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Design requests for the team, and the same list as "My jobs" for a designer. */
class DesignRequestController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', DesignRequest::class);

        if ($request->user()->cannot('create', DesignRequest::class)) {
            return view('admin.requests.jobs', [
                'jobs' => DesignRequest::where('designer_id', $request->user()->designerProfile?->id ?? 0)->latest('id')->paginate(25),
            ]);
        }

        $status = RequestStatus::tryFrom((string) $request->query('status'));
        $term = $request->string('q')->trim()->toString();
        $number = (int) preg_replace('/^\D*/', '', $term);

        return view('admin.requests.index', [
            'requests' => DesignRequest::with(['category', 'designer'])
                ->when($status, fn ($q) => $q->where('status', $status))
                ->when($request->boolean('unseen'), fn ($q) => $q->unseen())
                ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q->whereAny(['name', 'phone', 'email'], 'like', "%{$term}%")
                    ->when($number, fn ($q) => $q->orWhere('id', $number))))
                ->latest('id')->paginate(25)->withQueryString(),
            'status' => $status,
            'counts' => DesignRequest::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', DesignRequest::class);

        return view('admin.requests.create', [
            'categories' => $this->categories(),
            'designers' => DesignerProfile::visible()->where('is_demo', false)->orderBy('id')->get(),
        ]);
    }

    public function store(StoreCounterRequestRequest $request, DesignRequests $requests): RedirectResponse
    {
        $designRequest = $requests->create($request->requestData(), $request->references(), null, $request->boolean('is_test'));

        return redirect()->route('admin.requests.show', $designRequest)->with('status', 'Request saved.');
    }

    public function show(Request $request, DesignRequest $designRequest, QuoteDefaults $defaults): View
    {
        Gate::authorize('view', $designRequest);
        $designRequest->load(['files.designRequest', 'messages', 'category', 'designer.user']);

        if ($request->user()->cannot('manage', $designRequest)) {
            return view('admin.requests.job', [
                'request' => $designRequest,
                'messages' => $designRequest->messages->where('thread', DesignRequestMessage::DESIGNER),
            ]);
        }

        $designRequest->forceFill(['team_seen_at' => now()])->saveQuietly();

        return view('admin.requests.show', [
            'request' => $designRequest->load(['payments.recorder', 'preferredDesigner', 'user']),
            'designers' => DesignerProfile::with('user')
                ->whereHas('user', fn ($q) => $q->active()->where('role', Role::Designer))
                ->when(! $designRequest->is_test, fn ($q) => $q->where('is_demo', false))
                ->orderByRaw('published_at is null')->orderBy('id')->get(),
            'defaults' => $defaults->all(),
            'activities' => Activity::whereMorphedTo('subject', $designRequest)->latest('id')->get(),
        ]);
    }

    public function destroy(DesignRequest $designRequest): RedirectResponse
    {
        Gate::authorize('delete', $designRequest);
        Activity::record("Deleted the design request {$designRequest->code()} of {$designRequest->name}");
        $designRequest->delete();

        return redirect()->route('admin.requests.index')->with('status', 'Request deleted.');
    }

    /** @return Collection<int, Category> */
    private function categories(): Collection
    {
        return Category::ofType(CategoryType::Design)->active()->whereNull('parent_id')->ordered()->get();
    }
}

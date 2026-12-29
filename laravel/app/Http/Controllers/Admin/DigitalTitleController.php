<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CategoryType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DigitalTitleRequest;
use App\Models\Activity;
use App\Models\Catalogue;
use App\Models\Category;
use App\Models\DigitalTitle;
use App\Services\TitlePages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Catalogues people read on the website, and the free Archives. */
class DigitalTitleController extends Controller
{
    public function __construct(private readonly TitlePages $pages) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', DigitalTitle::class);
        $term = $request->string('q')->trim()->toString();

        return view('admin.digital-titles.index', [
            'titles' => DigitalTitle::with('category')->withCount('orders')
                ->when($term !== '', fn ($q) => $q->whereAny(['title', 'edition'], 'like', "%{$term}%"))
                ->latest('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', DigitalTitle::class);

        return $this->form(new DigitalTitle);
    }

    public function store(DigitalTitleRequest $request): RedirectResponse
    {
        return $this->save(new DigitalTitle, $request);
    }

    public function edit(DigitalTitle $digitalTitle): View
    {
        Gate::authorize('update', $digitalTitle);

        return $this->form($digitalTitle);
    }

    public function update(DigitalTitleRequest $request, DigitalTitle $digitalTitle): RedirectResponse
    {
        return $this->save($digitalTitle, $request);
    }

    /** Called by the edit page again and again until every page is ready. */
    public function prepare(DigitalTitle $digitalTitle): JsonResponse
    {
        Gate::authorize('update', $digitalTitle);
        $this->pages->prepareNext($digitalTitle);

        return response()->json(['ready' => $digitalTitle->pages_ready, 'total' => $digitalTitle->pages_total]);
    }

    public function destroy(DigitalTitle $digitalTitle): RedirectResponse
    {
        Gate::authorize('delete', $digitalTitle);
        $digitalTitle->delete();
        Activity::record("Deleted the digital catalogue {$digitalTitle->title}");

        return redirect()->route('admin.digital-titles.index')->with('status', "\"{$digitalTitle->title}\" deleted.");
    }

    private function form(DigitalTitle $title): View
    {
        return view('admin.digital-titles.form', [
            'title' => $title,
            'collections' => Category::ofType(CategoryType::Title)->with('parent')->ordered()->get(),
            'catalogues' => Catalogue::orderBy('title')->get(['id', 'title', 'code']),
        ]);
    }

    private function save(DigitalTitle $title, DigitalTitleRequest $request): RedirectResponse
    {
        $title->fill($request->titleData());
        $cleared = $request->boolean('rights_cleared');

        if ($cleared !== (bool) $title->rights_cleared_at) {
            $title->rights_cleared_at = $cleared ? now() : null;
        }

        $title->save();

        if ($title->wasChanged('rights_cleared_at') || ($title->wasRecentlyCreated && $cleared)) {
            Activity::record(($cleared ? 'Confirmed' : 'Withdrew')." the digital rights of {$title->title}", $title, $title->rights_note);
        }

        if ($request->hasFile('pdf')) {
            $this->pages->replacePdf($title, $request->file('pdf'));
        }

        return redirect()->route('admin.digital-titles.edit', $title)->with('status', "\"{$title->title}\" saved.");
    }
}

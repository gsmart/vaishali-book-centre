<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\SavesProducts;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CatalogueRequest;
use App\Models\Catalogue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CatalogueController extends Controller
{
    use SavesProducts;

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Catalogue::class);

        $catalogues = Catalogue::query()
            ->with('designTypes')
            ->when($request->query('q'), function ($q, $term) {
                $q->where(fn ($q) => $q->where('title', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%"));
            })
            ->ranked()
            ->paginate(20)
            ->withQueryString();

        return view('admin.catalogues.index', compact('catalogues'));
    }

    public function create(): View
    {
        Gate::authorize('create', Catalogue::class);

        return view('admin.catalogues.form', ['catalogue' => new Catalogue, 'designTypes' => $this->designTypeOptions()]);
    }

    public function store(CatalogueRequest $request): RedirectResponse
    {
        return $this->save(new Catalogue, $request, 'added');
    }

    public function edit(Catalogue $catalogue): View
    {
        Gate::authorize('update', $catalogue);

        return view('admin.catalogues.form', ['catalogue' => $catalogue, 'designTypes' => $this->designTypeOptions($catalogue)]);
    }

    public function update(CatalogueRequest $request, Catalogue $catalogue): RedirectResponse
    {
        return $this->save($catalogue, $request, 'updated');
    }

    public function destroy(Catalogue $catalogue): RedirectResponse
    {
        Gate::authorize('delete', $catalogue);

        $catalogue->delete();

        return redirect()->route('admin.catalogues.index')->with('status', "\"{$catalogue->title}\" deleted.");
    }

    private function save(Catalogue $catalogue, CatalogueRequest $request, string $done): RedirectResponse
    {
        $this->saveProduct($catalogue->fill($request->catalogueData()), $request, 'catalogues', 'VBC-C-%04d');

        return redirect()->route('admin.catalogues.index')->with('status', "\"{$catalogue->title}\" {$done}.");
    }
}

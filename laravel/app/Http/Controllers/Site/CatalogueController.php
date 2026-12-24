<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Catalogue;
use App\Models\DesignType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogueController extends Controller
{
    public function index(Request $request): View
    {
        $types = DesignType::active()->whereHas('catalogues', fn ($q) => $q->published())->ordered()->get();
        $type = $types->firstWhere('id', $request->integer('type'));

        $catalogues = Catalogue::published()
            ->when($type, fn ($q) => $q->whereRelation('designTypes', 'design_types.id', $type->id))
            ->ranked()
            ->cursorPaginate(12)
            ->withQueryString();

        return view('site.catalogue.index', compact('catalogues', 'types', 'type'));
    }

    public function show(string $slug): View|RedirectResponse
    {
        // Addresses from before catalogues had names: /catalogue/3
        if (ctype_digit($slug)) {
            return redirect()->route('catalogue.show', "catalogue-{$slug}", 301);
        }

        $catalogue = Catalogue::published()->where('slug', $slug)->firstOrFail();

        // Catalogues in the same design types first, then the top ranked ones.
        $typeIds = $catalogue->designTypes->modelKeys();
        $related = Catalogue::published()->whereKeyNot($catalogue->id)
            ->withCount(['designTypes as shared_types' => fn ($q) => $q->whereIn('design_types.id', $typeIds)])
            ->orderByDesc('shared_types')->ranked()->take(4)->get();

        return view('site.catalogue.show', compact('catalogue', 'related'));
    }
}

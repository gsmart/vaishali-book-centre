<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DesignTypeRequest;
use App\Models\DesignType;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Masters > Design types. Guarded by the permission middleware (see routes/web.php). */
class DesignTypeController extends Controller
{
    public function index(): View
    {
        return view('admin.design-types.index', [
            'types' => DesignType::withCount(['catalogues', 'designs'])->ordered()->get(),
        ]);
    }

    public function store(DesignTypeRequest $request): RedirectResponse
    {
        DesignType::create($request->validated() + ['sort_order' => DesignType::max('sort_order') + 1]);

        return back()->with('status', 'Design type added.');
    }

    public function update(DesignTypeRequest $request, DesignType $designType): RedirectResponse
    {
        $designType->update($request->validated() + ['is_active' => $request->boolean('is_active')]);

        return back()->with('status', 'Design type updated.');
    }

    public function destroy(DesignType $designType): RedirectResponse
    {
        if ($designType->catalogues()->exists() || $designType->designs()->exists()) {
            return back()->with('error', "\"{$designType->name}\" is still used. Hide it instead, or remove it from those items first.");
        }

        $designType->delete();

        return back()->with('status', 'Design type deleted.');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DesignType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Masters > Design types. Owner only (see the role middleware in routes/web.php). */
class DesignTypeController extends Controller
{
    public function index(): View
    {
        return view('admin.design-types.index', [
            'types' => DesignType::withCount(['catalogues', 'designs'])->ordered()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        DesignType::create($this->validated($request) + ['sort_order' => DesignType::max('sort_order') + 1]);

        return back()->with('status', 'Design type added.');
    }

    public function update(Request $request, DesignType $designType): RedirectResponse
    {
        $designType->update($this->validated($request, $designType) + ['is_active' => $request->boolean('is_active')]);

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

    private function validated(Request $request, ?DesignType $type = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('design_types')->ignore($type)],
            'sort_order' => ['sometimes', 'required', 'integer', 'min:0', 'max:9999'],
        ]);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CategoryType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AccessPlanRequest;
use App\Models\AccessPlan;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Collection passes, library subscriptions and memberships. */
class AccessPlanController extends Controller
{
    public function index(): View
    {
        return view('admin.plans.index', ['plans' => AccessPlan::with('category')->withCount('orders')->orderBy('sort_order')->orderBy('id')->get()]);
    }

    public function create(): View
    {
        return $this->form(new AccessPlan(['months' => 12]));
    }

    public function store(AccessPlanRequest $request): RedirectResponse
    {
        return $this->save(new AccessPlan, $request);
    }

    public function edit(AccessPlan $plan): View
    {
        return $this->form($plan);
    }

    public function update(AccessPlanRequest $request, AccessPlan $plan): RedirectResponse
    {
        return $this->save($plan, $request);
    }

    public function destroy(AccessPlan $plan): RedirectResponse
    {
        if ($plan->orders()->exists()) {
            return back()->with('error', 'Customers ordered this plan, so it is kept. Take it off the site instead.');
        }

        $plan->delete();

        return redirect()->route('admin.plans.index')->with('status', "\"{$plan->name}\" deleted.");
    }

    private function form(AccessPlan $plan): View
    {
        return view('admin.plans.form', ['plan' => $plan, 'collections' => Category::ofType(CategoryType::Title)->with('parent')->ordered()->get()]);
    }

    private function save(AccessPlan $plan, AccessPlanRequest $request): RedirectResponse
    {
        $plan->fill($request->planData())->save();

        return redirect()->route('admin.plans.index')->with('status', "\"{$plan->name}\" saved.");
    }
}

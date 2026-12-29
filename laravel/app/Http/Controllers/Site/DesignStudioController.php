<?php

namespace App\Http\Controllers\Site;

use App\Enums\CategoryType;
use App\Enums\Feature;
use App\Enums\FeatureMode;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDesignRequestRequest;
use App\Models\Category;
use App\Services\DesignRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Custom Design Studio: the form to ask for a design. No account is needed. */
class DesignStudioController extends Controller
{
    public function create(Request $request): View
    {
        $user = $request->user();

        return view('site.design-studio', [
            'categories' => Category::ofType(CategoryType::Design)->active()->whereNull('parent_id')->ordered()->get(),
            'designer' => StoreDesignRequestRequest::findDesigner(old('designer', $request->query('designer')))?->publicVersion(),
            'customer' => $user?->hasRole(Role::Jeweller) ? $user : null,
        ]);
    }

    public function store(StoreDesignRequestRequest $request, DesignRequests $requests): RedirectResponse
    {
        $user = $request->user();
        $designRequest = $requests->create(
            $request->requestData(),
            $request->references(),
            $user?->hasRole(Role::Jeweller) ? $user : null,
            isTest: Feature::DesignStudio->mode() === FeatureMode::Test,
        );

        return redirect($designRequest->trackingUrl())
            ->with('request_status', 'Thank you. We have your request. Save this page: you can follow everything here.');
    }
}

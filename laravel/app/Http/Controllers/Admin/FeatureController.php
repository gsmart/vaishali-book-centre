<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Feature;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FeaturesRequest;
use App\Services\FeatureSettings;
use App\Services\Outbox;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Switches for parts of the site. Owner only (see the role middleware in routes/web.php). */
class FeatureController extends Controller
{
    public function edit(Settings $settings, Outbox $outbox): View
    {
        return view('admin.features.edit', [
            'features' => Feature::cases(),
            'enquiryEmail' => $settings->enquiryEmail(),
            'emailIsSetUp' => $outbox->isSetUp(),
        ]);
    }

    public function update(FeaturesRequest $request, FeatureSettings $settings): RedirectResponse
    {
        $settings->save($request->validated('features') ?? [], $request->validated('enquiry_email'));

        return back()->with('status', 'Settings saved.');
    }
}

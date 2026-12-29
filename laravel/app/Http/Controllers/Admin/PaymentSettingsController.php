<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentDriver;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PaymentSettingsRequest;
use App\Models\Activity;
use App\Support\PaymentSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** How customers pay. Owner only (see the role middleware in routes/web.php). */
class PaymentSettingsController extends Controller
{
    public function edit(PaymentSettings $settings): View
    {
        return view('admin.payment-settings', ['driver' => $settings->driver(), 'instructions' => $settings->instructions()]);
    }

    public function update(PaymentSettingsRequest $request, PaymentSettings $settings): RedirectResponse
    {
        $driver = $request->enum('driver', PaymentDriver::class);
        $settings->save($driver, $request->validated('instructions'));
        Activity::record("Changed the payment settings: {$driver->label()}");

        return back()->with('status', 'Saved.');
    }
}

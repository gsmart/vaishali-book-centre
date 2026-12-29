<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\QuoteDefaultsRequest;
use App\Models\Activity;
use App\Support\QuoteDefaults;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** First values of new quotes. Owner only (see the role middleware in routes/web.php). */
class QuoteDefaultsController extends Controller
{
    public function edit(QuoteDefaults $defaults): View
    {
        return view('admin.requests.defaults', ['defaults' => $defaults->all()]);
    }

    public function update(QuoteDefaultsRequest $request, QuoteDefaults $defaults): RedirectResponse
    {
        $defaults->save($request->validated());
        Activity::record('Changed the quote defaults');

        return back()->with('status', 'Saved. New quotes start with these values.');
    }
}

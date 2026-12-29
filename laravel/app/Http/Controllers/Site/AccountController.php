<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\AccessGrant;
use App\Services\Library;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The customer's own page, in the design of the website. */
class AccountController extends Controller
{
    public function __invoke(Request $request, Library $library): View
    {
        $user = $request->user();

        return view('site.account.index', [
            'user' => $user,
            'titles' => $library->titles($user)->map(fn ($title) => [$title, $library->grantFor($user, $title)]),
            // One line for each thing bought, also when it was renewed.
            'grants' => $user->accessGrants()->with(['item', 'order'])->orderByDesc('ends_at')->get()->unique(fn (AccessGrant $grant) => $grant->item_type.$grant->item_id),
            'orders' => $user->orders()->latest('id')->get(),
            'requests' => $user->designRequests()->latest('id')->get(),
        ]);
    }
}

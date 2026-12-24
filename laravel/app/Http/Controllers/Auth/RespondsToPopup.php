<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Answer for the login popup on the public site (partials/site/account-popup). */
trait RespondsToPopup
{
    /** Staff and designers go to their panel; jewellers stay on the page they were reading (null). */
    protected function popupResponse(Request $request): JsonResponse
    {
        return response()->json([
            'redirect' => $request->user()->hasRole(Role::Jeweller) ? null : route('dashboard'),
        ]);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RequestMessageRequest;
use App\Models\DesignRequest;
use App\Services\DesignRequests;
use Illuminate\Http\RedirectResponse;

class RequestMessageController extends Controller
{
    public function __invoke(RequestMessageRequest $request, DesignRequest $designRequest, DesignRequests $requests): RedirectResponse
    {
        $requests->message($designRequest, $request->validated('thread'), $request->validated('body'), $request->user()->isTeam(), $request->user());

        return back()->with('status', 'Message sent.');
    }
}

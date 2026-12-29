<?php

namespace App\Http\Controllers\Site;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerReplyRequest;
use App\Models\DesignRequest;
use App\Models\DesignRequestFile;
use App\Models\DesignRequestMessage;
use App\Services\DesignRequests;
use App\Support\PrivateFiles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** The customer's private page, opened with the secret link. Shows only what the team shared with them. */
class RequestTrackingController extends Controller
{
    public function show(DesignRequest $designRequest): View
    {
        $designRequest->load(['files', 'payments', 'category', 'designer', 'messages' => fn ($q) => $q->where('thread', DesignRequestMessage::CUSTOMER)]);

        return view('site.design-request', ['request' => $designRequest]);
    }

    public function update(CustomerReplyRequest $request, DesignRequest $designRequest, DesignRequests $requests): RedirectResponse
    {
        $body = (string) $request->validated('body');

        $status = match ($request->validated('action')) {
            'accept' => [$requests->accept($designRequest, $request->validated('accepted_name')), 'Thank you. You accepted the quote.'],
            'approve' => [$requests->approveDesign($designRequest), 'Thank you. You approved the design.'],
            'changes' => [$requests->askForChanges($designRequest, $body, byCustomer: true), 'Thank you. We passed on your changes.'],
            default => [$requests->message($designRequest, DesignRequestMessage::CUSTOMER, $body, false, $request->user()), 'Message sent.'],
        };

        return redirect($designRequest->trackingUrl())->with('request_status', $status[1]);
    }

    public function file(DesignRequest $designRequest, DesignRequestFile $file): Response
    {
        abort_unless($file->design_request_id === $designRequest->id && $file->customer_at, 404);

        return PrivateFiles::respond($file);
    }

    /** Puts the request in the account of the customer who is logged in. */
    public function claim(Request $request, DesignRequest $designRequest): RedirectResponse
    {
        abort_unless($request->user()->hasRole(Role::Jeweller) && $designRequest->user_id === null, 403);
        $designRequest->forceFill(['user_id' => $request->user()->id])->save();

        return redirect($designRequest->trackingUrl())->with('request_status', 'Saved. You can now find it in your account.');
    }
}

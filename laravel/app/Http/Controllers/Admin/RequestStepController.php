<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RequestStep;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignDesignerRequest;
use App\Http\Requests\Admin\QuoteRequest;
use App\Http\Requests\Admin\RequestStepRequest;
use App\Http\Requests\Admin\ShareDesignsRequest;
use App\Models\DesignRequest;
use App\Services\DesignRequests;
use Illuminate\Http\RedirectResponse;

/** Moves a design request on. The rules are in App\Services\DesignRequests. */
class RequestStepController extends Controller
{
    public function __construct(private readonly DesignRequests $requests) {}

    public function assign(AssignDesignerRequest $request, DesignRequest $designRequest): RedirectResponse
    {
        $this->requests->assign(
            $designRequest,
            $request->filled('designer_id') ? $request->designer() : null,
            $request->validated('designer_brief'),
            array_map('intval', $request->validated('references') ?? []),
        );

        return back()->with('status', 'Saved.');
    }

    public function quote(QuoteRequest $request, DesignRequest $designRequest): RedirectResponse
    {
        $this->requests->quote($designRequest, $request->quoteData());

        return back()->with('status', $designRequest->email ? 'Quote sent.' : 'Quote ready. This customer has no email address, so send them the link.');
    }

    public function share(ShareDesignsRequest $request, DesignRequest $designRequest): RedirectResponse
    {
        $this->requests->share($designRequest, array_map('intval', $request->validated('files') ?? []), $request->validated('message'), $request->user());

        return back()->with('status', 'The customer can see it now.');
    }

    public function step(RequestStepRequest $request, DesignRequest $designRequest, RequestStep $step): RedirectResponse
    {
        $note = $request->validated('note');

        match ($step) {
            RequestStep::Accept => $this->requests->accept($designRequest, $designRequest->name, $note),
            RequestStep::Start => $this->requests->start($designRequest, $note),
            RequestStep::Changes => $this->requests->askForChanges($designRequest, $note, byCustomer: false),
            RequestStep::Approve => $this->requests->approveDesign($designRequest, $note),
            RequestStep::Deliver => $this->requests->deliver($designRequest, $note),
            RequestStep::Settle => $this->requests->settle($designRequest, $note),
            RequestStep::Cancel => $this->requests->cancel($designRequest, $note),
            RequestStep::Reopen => $this->requests->reopen($designRequest, $note),
        };

        return back()->with('status', $step->done());
    }
}

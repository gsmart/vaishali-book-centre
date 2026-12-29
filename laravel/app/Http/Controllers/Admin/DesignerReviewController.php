<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProfileStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApproveProfileRequest;
use App\Http\Requests\Admin\SendBackProfileRequest;
use App\Http\Requests\Admin\SubmitProfileRequest;
use App\Models\DesignerProfile;
use App\Services\DesignerProfiles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** The designer sends their profile in; the team approves it, asks for changes or rejects it. */
class DesignerReviewController extends Controller
{
    public function __construct(private readonly DesignerProfiles $profiles) {}

    public function submit(SubmitProfileRequest $request, DesignerProfile $designer): RedirectResponse
    {
        $this->profiles->submit($designer, $request->user());

        return back()->with('status', 'Sent. We will look at your profile and let you know.');
    }

    public function withdraw(DesignerProfile $designer): RedirectResponse
    {
        Gate::authorize('withdraw', $designer);
        $this->profiles->withdraw($designer);

        return redirect()->route('admin.designers.edit', $designer)->with('status', 'You can edit your profile again. Send it when it is ready.');
    }

    public function approve(ApproveProfileRequest $request, DesignerProfile $designer): RedirectResponse
    {
        $this->profiles->approve($designer, $request->user(), $request->validated('note'));

        return back()->with('status', 'Profile approved.');
    }

    public function sendBack(SendBackProfileRequest $request, DesignerProfile $designer): RedirectResponse
    {
        $status = $request->enum('decision', ProfileStatus::class);
        $this->profiles->sendBack($designer, $status, $request->validated('review_note'));

        return back()->with('status', $status === ProfileStatus::Rejected ? 'Profile rejected.' : 'Sent back to the designer.');
    }

    public function unpublish(Request $request, DesignerProfile $designer): RedirectResponse
    {
        Gate::authorize('review', $designer);
        $this->profiles->unpublish($designer, $request->validate(['note' => ['nullable', 'string', 'max:1000']])['note'] ?? null);

        return back()->with('status', 'Taken off the site.');
    }
}

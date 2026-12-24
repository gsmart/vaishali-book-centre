<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DesignStatus;
use App\Http\Controllers\Controller;
use App\Models\Design;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Review flow: the designer submits, the owner approves or rejects with a note.
 * TODO(notifications): email the designer when a design is approved or rejected.
 */
class DesignReviewController extends Controller
{
    public function submit(Design $design): RedirectResponse
    {
        Gate::authorize('submit', $design);

        $design->forceFill([
            'status' => DesignStatus::Submitted,
            'submitted_at' => now(),
        ])->save();

        return back()->with('status', 'Design submitted for review.');
    }

    public function approve(Design $design): RedirectResponse
    {
        Gate::authorize('review', $design);

        $design->forceFill([
            'status' => DesignStatus::Approved,
            'review_note' => null,
            'reviewed_at' => now(),
        ])->save();

        return back()->with('status', 'Design approved.');
    }

    public function reject(Request $request, Design $design): RedirectResponse
    {
        Gate::authorize('review', $design);

        $validated = $request->validate([
            'review_note' => ['required', 'string', 'max:2000'],
        ]);

        $design->forceFill([
            'status' => DesignStatus::Rejected,
            'review_note' => $validated['review_note'],
            'reviewed_at' => now(),
        ])->save();

        return back()->with('status', 'Design rejected and sent back to the designer.');
    }
}

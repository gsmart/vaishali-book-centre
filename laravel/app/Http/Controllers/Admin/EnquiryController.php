<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EnquiryStatus;
use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** TODO(exports): CSV export of enquiries for the owner and box manager. */
class EnquiryController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Enquiry::class);

        $status = EnquiryStatus::tryFrom((string) $request->query('status'));

        $enquiries = Enquiry::query()
            ->with('box')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.enquiries.index', compact('enquiries', 'status'));
    }

    public function show(Enquiry $enquiry): View
    {
        Gate::authorize('view', $enquiry);

        $enquiry->load('box');

        return view('admin.enquiries.show', compact('enquiry'));
    }

    public function update(Request $request, Enquiry $enquiry): RedirectResponse
    {
        Gate::authorize('update', $enquiry);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(EnquiryStatus::class)],
        ]);

        $enquiry->forceFill(['status' => $validated['status']])->save();

        return back()->with('status', 'Enquiry marked as '.$enquiry->status->label().'.');
    }

    public function destroy(Enquiry $enquiry): RedirectResponse
    {
        Gate::authorize('delete', $enquiry);

        $enquiry->delete();

        return redirect()->route('admin.enquiries.index')->with('status', 'Enquiry deleted.');
    }
}

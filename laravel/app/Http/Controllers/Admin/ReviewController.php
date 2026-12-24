<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Reviews are hidden until the owner approves them. Owner only. */
class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $approved = $request->query('status') === 'approved';

        $reviews = Review::with(['user', 'reviewable'])
            ->when($approved, fn ($q) => $q->whereNotNull('approved_at'), fn ($q) => $q->whereNull('approved_at'))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.reviews.index', compact('reviews', 'approved'));
    }

    /** Approve, or hide again. */
    public function update(Review $review): RedirectResponse
    {
        $review->forceFill(['approved_at' => $review->approved_at ? null : now()])->save();

        return back()->with('status', $review->approved_at ? 'Review is now on the site.' : 'Review hidden.');
    }

    public function destroy(Review $review): RedirectResponse
    {
        $review->delete();

        return back()->with('status', 'Review deleted.');
    }
}

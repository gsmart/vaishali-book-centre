<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AccessGrantRequest;
use App\Models\AccessGrant;
use App\Services\AccessGrants;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Who can read what, and until when. New access starts with an order. */
class AccessGrantController extends Controller
{
    public function index(Request $request): View
    {
        $term = $request->string('q')->trim()->toString();

        return view('admin.access.index', [
            'grants' => AccessGrant::with(['user', 'order'])
                ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                    ->whereHas('user', fn ($q) => $q->whereAny(['name', 'email', 'phone'], 'like', "%{$term}%"))
                    ->orWhereHas('order', fn ($q) => $q->where('item_name', 'like', "%{$term}%"))))
                ->when($request->boolean('ending'), fn ($q) => $q->current()->where('ends_at', '<', now()->addDays(30)))
                ->orderByDesc('id')->paginate(25)->withQueryString(),
        ]);
    }

    public function update(AccessGrantRequest $request, AccessGrant $grant, AccessGrants $grants): RedirectResponse
    {
        $note = $request->validated('note');

        match ($request->validated('action')) {
            // Until the end of that day in India.
            'end' => $grants->changeEnd($grant, Carbon::parse($request->validated('ends_on'), config('vbc.timezone'))->endOfDay()->utc(), $note),
            'stop' => $grants->stop($grant, $note),
            'resume' => $grants->resume($grant, $note),
        };

        return back()->with('status', 'Access changed.');
    }
}

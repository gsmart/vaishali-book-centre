<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Who did what in the admin panel. Owner only. */
class ActivityController extends Controller
{
    public function __invoke(Request $request): View
    {
        $term = $request->string('q')->trim()->toString();

        return view('admin.activity.index', [
            'activities' => Activity::when($term !== '', fn ($q) => $q->whereAny(['description', 'user_name', 'note'], 'like', "%{$term}%"))
                ->latest('id')->paginate(50)->withQueryString(),
        ]);
    }
}

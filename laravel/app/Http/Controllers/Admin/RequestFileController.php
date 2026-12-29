<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RequestFileKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RequestFilesRequest;
use App\Models\Activity;
use App\Models\DesignRequest;
use App\Models\DesignRequestFile;
use App\Services\DesignRequests;
use App\Support\PrivateFiles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/** Files of a design request, for the team and the assigned designer. */
class RequestFileController extends Controller
{
    public function store(RequestFilesRequest $request, DesignRequest $designRequest, DesignRequests $requests): RedirectResponse
    {
        $requests->addWork($designRequest, $request->enum('kind', RequestFileKind::class), $request->uploads(), $request->validated('url'), $request->user());

        return back()->with('status', 'Added.');
    }

    public function show(Request $request, DesignRequest $designRequest, DesignRequestFile $file): Response
    {
        Gate::authorize('view', $designRequest);
        // A designer only opens what was shared with them.
        abort_unless($request->user()->can('manage', $designRequest) || $file->designer_at, 404);

        return PrivateFiles::respond($file);
    }

    /** Only before the customer has seen it. */
    public function destroy(Request $request, DesignRequest $designRequest, DesignRequestFile $file): RedirectResponse
    {
        Gate::authorize('view', $designRequest);
        abort_unless($request->user()->can('manage', $designRequest) || $file->uploaded_by === $request->user()->id, 403);
        abort_if($file->customer_at || $file->kind === RequestFileKind::Reference, 403);

        $file->delete();
        Activity::record("{$designRequest->code()}: Removed ".strtolower($file->kind->label())." {$file->name}", $designRequest);

        return back()->with('status', 'Removed.');
    }
}

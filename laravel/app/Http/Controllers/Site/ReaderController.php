<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\DigitalTitle;
use App\Services\Library;
use App\Services\ReadingLimit;
use App\Support\PageImage;
use App\Support\PrivateFiles;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** Reads a catalogue page by page. The PDF never leaves the server, and every page is checked again. */
class ReaderController extends Controller
{
    public function __construct(private readonly Library $library) {}

    public function show(Request $request, DigitalTitle $title): View
    {
        $canRead = $this->library->canRead($request->user(), $title);
        $pages = $canRead ? range(1, max(1, $title->pages_ready)) : ($title->isPublished() ? $title->previewPageNumbers() : []);
        abort_unless($pages && $title->pages_ready, 404);

        return view('site.digital.reader', compact('title', 'pages', 'canRead'));
    }

    public function page(Request $request, DigitalTitle $title, int $page, ReadingLimit $limit): Response
    {
        abort_unless($this->library->canReadPage($request->user(), $title, $page), $request->user() ? 403 : 401);
        $limit->count($request, $title);

        $picture = PrivateFiles::get($title->pagePath($page));
        abort_unless($picture, 404);
        // Visitors have no account, so their pages carry a short code of this visit.
        $reader = $request->user()?->accountCode() ?? 'VISITOR '.strtoupper(substr(hash('sha256', $request->session()->getId()), 0, 6));

        return response(PageImage::stamp($picture, $reader.'  '.now()->local('d M Y')), 200, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}

<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\DigitalTitle;
use App\Support\PageImage;
use App\Support\PdfFile;
use App\Support\PrivateFiles;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/** Turns the private PDF of a title into page pictures, a few at a time so no request runs long. */
class TitlePages
{
    private const AT_ONCE = 4;

    /** Replaces the PDF. The title is not readable again until its new pages are ready. */
    public function replacePdf(DigitalTitle $title, UploadedFile $file): void
    {
        $pages = PdfFile::open($file->getRealPath())->pages();
        $stored = PrivateFiles::store($file, "titles/{$title->id}");
        [$oldPdf, $oldPages] = [$title->pdf_path, $title->page_folder];

        $title->forceFill([
            'pdf_path' => $stored['path'], 'pdf_name' => $stored['name'],
            'page_folder' => "titles/{$title->id}/".Str::random(20), 'pages_total' => $pages, 'pages_ready' => 0,
        ])->save();

        PrivateFiles::delete($oldPdf);
        PrivateFiles::deleteFolder($oldPages);
        Activity::record("Uploaded a PDF with {$pages} pages for {$title->title}", $title);
    }

    /** Prepares the next pages. Called again until pages_ready reaches pages_total. */
    public function prepareNext(DigitalTitle $title): void
    {
        Cache::lock("title-pages-{$title->id}", 120)->get(function () use ($title) {
            $title->refresh();

            if ($title->pages_ready >= $title->pages_total) {
                return;
            }

            [$folder, $from] = [$title->page_folder, $title->pages_ready + 1];
            $to = min($title->pages_total, $title->pages_ready + self::AT_ONCE);

            PrivateFiles::withLocalCopy($title->pdf_path, function (string $path) use ($title, $from, $to) {
                $pdf = PdfFile::open($path);

                foreach (range($from, $to) as $page) {
                    $picture = $pdf->picture($page);
                    PrivateFiles::put($title->pagePath($page), PageImage::page($picture));
                    $page === 1 && PrivateFiles::put($title->coverPath(), PageImage::cover($picture));
                }
            });

            // Only when nobody replaced the PDF in the meantime.
            DigitalTitle::whereKey($title->id)->where('page_folder', $folder)->update(['pages_ready' => $to]);
            $title->refresh();
        });
    }
}

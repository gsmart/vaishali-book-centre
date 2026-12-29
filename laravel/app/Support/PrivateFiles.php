<?php

namespace App\Support;

use App\Models\DesignRequestFile;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/** Files only some people may open. They live on the disk named in filesystems.private, never in a public folder. */
class PrivateFiles
{
    /** @return array{path: string, name: string, size: int} */
    public static function store(UploadedFile $file, string $folder): array
    {
        // The name on the disk keeps the ending the person gave it, because CAD formats are not recognised by content.
        $path = $folder.'/'.Str::random(40).'.'.strtolower($file->getClientOriginalExtension());
        $stream = fopen($file->getRealPath(), 'r');
        self::disk()->put($path, $stream);
        is_resource($stream) && fclose($stream);

        return ['path' => $path, 'name' => self::name($file), 'size' => (int) $file->getSize()];
    }

    /** @return array{path: string, name: string, size: int} */
    public static function storeImage(string $webp, UploadedFile $original, string $folder): array
    {
        $path = $folder.'/'.Str::random(40).'.webp';
        self::disk()->put($path, $webp);

        return ['path' => $path, 'name' => self::name($original), 'size' => strlen($webp)];
    }

    /** Pictures open in the page; everything else is only ever downloaded. */
    public static function respond(DesignRequestFile $file): Response
    {
        if ($file->url) {
            return redirect()->away($file->url);
        }

        abort_unless($file->path && self::disk()->exists($file->path), 404);
        $headers = ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store'];

        return $file->isImage()
            ? self::disk()->response($file->path, $file->publicName(), $headers)
            : self::disk()->download($file->path, $file->publicName(), $headers + ['Content-Type' => 'application/octet-stream']);
    }

    public static function put(string $path, string $contents): void
    {
        self::disk()->put($path, $contents);
    }

    public static function get(string $path): ?string
    {
        return self::disk()->get($path);
    }

    /** For tools that need a real file: a bucket has none on the server. */
    public static function withLocalCopy(string $path, callable $use): void
    {
        $copy = tempnam(sys_get_temp_dir(), 'vbc');

        try {
            $target = fopen($copy, 'w');
            stream_copy_to_stream(self::disk()->readStream($path), $target);
            fclose($target);
            $use($copy);
        } finally {
            @unlink($copy);
        }
    }

    public static function deleteFolder(?string $folder): void
    {
        if ($folder) {
            self::disk()->deleteDirectory($folder);
        }
    }

    public static function delete(?string $path): void
    {
        if ($path) {
            self::disk()->delete($path);
        }
    }

    /** Hosts such as Laravel Cloud empty the server's own disk on every release. */
    public static function mayBeLost(): bool
    {
        return app()->isProduction() && config('filesystems.disks.'.config('filesystems.private').'.driver') === 'local';
    }

    /** Largest file the server accepts, in kilobytes. */
    public static function maxKilobytes(): int
    {
        return min(100 * 1024, intdiv((int) UploadedFile::getMaxFilesize(), 1024));
    }

    private static function name(UploadedFile $file): string
    {
        return Str::limit($file->getClientOriginalName(), 200, '');
    }

    private static function disk(): Filesystem
    {
        return Storage::disk(config('filesystems.private'));
    }
}

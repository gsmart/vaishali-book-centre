<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Photos added in the admin panel. They live on the disk named in filesystems.uploads.
 * Paths under theme/ ship with the site instead: they can be shown but are never deleted.
 */
class Uploads
{
    public static function store(UploadedFile $file, string $folder): string
    {
        return $file->store($folder, config('filesystems.uploads'));
    }

    /** For design work: only a small, watermarked copy is stored. */
    public static function storePreview(UploadedFile $file, string $folder): string
    {
        $path = $folder.'/'.Str::random(40).'.webp';
        self::disk()->put($path, PreviewImage::make($file));

        return $path;
    }

    /** Address of an uploaded photo, or of a placeholder when there is none. */
    public static function url(?string $path): string
    {
        $path = $path ?: 'theme/media/product/jewellery01.webp';

        return self::isTheme($path) ? asset($path) : self::disk()->url($path);
    }

    public static function delete(?string $path): void
    {
        if ($path && ! self::isTheme($path)) {
            self::disk()->delete($path);
        }
    }

    private static function isTheme(string $path): bool
    {
        return str_starts_with($path, 'theme/');
    }

    private static function disk(): Filesystem
    {
        return Storage::disk(config('filesystems.uploads'));
    }
}

<?php

namespace App\Support;

/**
 * Address of a CSS or JS file in public/ with a fingerprint of its content, e.g. /css/site.css?v=1a2b3c4d.
 *
 * Laravel Cloud serves static files dated 1980 and without an expiry, so browsers keep their copy
 * for years. A changed file therefore needs a new address, or returning visitors see the old one.
 */
class Asset
{
    /** @var array<string, string> */
    private static array $urls = [];

    public static function url(string $path): string
    {
        return self::$urls[$path] ??= asset($path).(is_file($file = public_path($path)) ? '?v='.substr(md5_file($file), 0, 8) : '');
    }
}

<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * Turns a design photo into what visitors may see: small, with the VBC mark repeated across it.
 * The original is not kept, so there is no clean copy to find.
 */
class PreviewImage
{
    private const MAX_SIDE = 1000;

    private const MAX_PIXELS = 30_000_000;

    /** @return string the preview as WebP */
    public static function make(UploadedFile $file, string $field = 'preview_image'): string
    {
        $image = self::read($file, $field, self::MAX_SIDE);
        self::mark($image);

        return self::webp($image);
    }

    /** Without the mark, for photos a customer sends us. Making a new file drops hidden details such as the place it was taken. */
    public static function clean(UploadedFile $file, string $field): string
    {
        return self::webp(self::read($file, $field, 1600));
    }

    /** Drawn upright on a new canvas, no side longer than $side. */
    private static function read(UploadedFile $file, string $field, int $side): GdImage
    {
        [$width, $height] = @getimagesize($file->getRealPath()) ?: [0, 0];

        if ($width * $height > self::MAX_PIXELS) {
            throw ValidationException::withMessages([$field => 'This photo is too large. Please use one under 30 megapixels.']);
        }

        $image = $width ? @imagecreatefromstring($file->getContent()) : false;

        if (! $image) {
            throw ValidationException::withMessages([$field => 'This photo could not be read. Please save it as JPG or PNG and try again.']);
        }

        return self::shrink(self::upright($image, $file), $side);
    }

    public static function webp(GdImage $image): string
    {
        ob_start();
        imagewebp($image, null, 80);

        return (string) ob_get_clean();
    }

    /** Phones store photos sideways with a note on how to turn them. */
    private static function upright(GdImage $image, UploadedFile $file): GdImage
    {
        $orientation = function_exists('exif_read_data') ? (@exif_read_data($file->getRealPath())['Orientation'] ?? 1) : 1;
        $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;

        return $angle ? imagerotate($image, $angle, 0) : $image;
    }

    public static function shrink(GdImage $image, int $side): GdImage
    {
        $scale = min(1, $side / max(imagesx($image), imagesy($image)));
        $width = max(1, (int) round(imagesx($image) * $scale));
        $height = max(1, (int) round(imagesy($image) * $scale));

        $small = imagecreatetruecolor($width, $height);
        imagefill($small, 0, 0, imagecolorallocate($small, 255, 255, 255)); // behind transparent PNGs
        imagecopyresampled($small, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));

        return $small;
    }

    /** $strength: 1 for previews, less for pages people read. */
    public static function mark(GdImage $image, float $strength = 1): void
    {
        $width = max(24, (int) round(max(imagesx($image), imagesy($image)) / 4));
        $dark = self::logo($width, 0x33, 0.30 * $strength);
        $light = self::logo($width, 0xFF, 0.45 * $strength);
        $height = imagesy($light);
        $shift = max(1, intdiv($width, 120));

        // Dark and light together, so it shows on any background. Every second row is moved half a step.
        for ($row = 0, $y = -intdiv($height, 3); $y < imagesy($image); $row++, $y += (int) round($height * 1.35)) {
            for ($x = $row % 2 ? -intdiv($width, 2) : intdiv($width, 6); $x < imagesx($image); $x += (int) round($width * 1.35)) {
                imagecopy($image, $dark, $x + $shift, $y + $shift, 0, 0, $width, $height);
                imagecopy($image, $light, $x, $y, 0, 0, $width, $height);
            }
        }
    }

    /** The logo in one grey tone and partly see-through. */
    private static function logo(int $width, int $grey, float $opacity): GdImage
    {
        $source = imagecreatefrompng(public_path('images/vbc-logo.png'));
        $logo = imagescale($source, $width);
        imagealphablending($logo, false);

        for ($x = 0; $x < imagesx($logo); $x++) {
            for ($y = 0; $y < imagesy($logo); $y++) {
                $alpha = (imagecolorat($logo, $x, $y) >> 24) & 0x7F; // 0 solid, 127 see-through
                imagesetpixel($logo, $x, $y, imagecolorallocatealpha($logo, $grey, $grey, $grey, 127 - (int) round((127 - $alpha) * $opacity)));
            }
        }

        return $logo;
    }
}

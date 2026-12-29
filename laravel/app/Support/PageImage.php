<?php

namespace App\Support;

use GdImage;

/** Pictures of catalogue pages: the VBC mark is part of the stored page, the reader's account is added when it is shown. */
class PageImage
{
    public static function page(string $picture): string
    {
        $image = imagecreatefromstring($picture);
        PreviewImage::mark($image, 0.3);

        return PreviewImage::webp($image);
    }

    public static function cover(string $picture): string
    {
        return PreviewImage::webp(PreviewImage::shrink(imagecreatefromstring($picture), 700));
    }

    /** $label is repeated across the page, so a copied page shows whose account it came from. */
    public static function stamp(string $webp, string $label): string
    {
        $image = imagecreatefromstring($webp);
        [$width, $height] = [imagesx($image), imagesy($image)];
        $text = self::text($label, (int) round(max($width, $height) / 6));

        foreach ([[0.04, 0.05], [0.62, 0.20], [0.22, 0.42], [0.66, 0.62], [0.08, 0.80]] as [$x, $y]) {
            imagecopy($image, $text, (int) ($width * $x), (int) ($height * $y), 0, 0, imagesx($text), imagesy($text));
        }

        return PreviewImage::webp($image);
    }

    /** GD's own letters, enlarged and partly see-through, so no font file is needed. */
    private static function text(string $label, int $width): GdImage
    {
        $label = preg_replace('/[^\x20-\x7E]/', '', $label);
        $text = imagecreatetruecolor(strlen($label) * 9 + 2, 17);
        imagealphablending($text, false);
        imagesavealpha($text, true);
        imagefill($text, 0, 0, imagecolorallocatealpha($text, 128, 128, 128, 127));
        imagestring($text, 5, 1, 1, $label, imagecolorallocatealpha($text, 255, 255, 255, 60));
        imagestring($text, 5, 0, 0, $label, imagecolorallocatealpha($text, 60, 40, 30, 60));

        $large = imagescale($text, max($width, imagesx($text)), -1, IMG_BILINEAR_FIXED);
        imagesavealpha($large, true);

        return $large;
    }
}

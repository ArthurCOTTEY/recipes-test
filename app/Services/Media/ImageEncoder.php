<?php

namespace App\Services\Media;

use GdImage;
use RuntimeException;

/**
 * Re-encodes untrusted uploads with GD: the image is fully decoded, so
 * metadata (EXIF, GPS) and any embedded payload are dropped, then written
 * back as WebP at several widths.
 */
class ImageEncoder
{
    /**
     * Largest accepted side, to bound the memory used by decoding.
     */
    public const MAX_SIDE = 6000;

    /**
     * @param  list<int>  $widths
     * @return list<array{width: int, height: int, contents: string}>
     */
    public function webpVariants(string $contents, array $widths, int $quality = 82): array
    {
        $size = @getimagesizefromstring($contents);

        if ($size === false || $size[0] < 1 || $size[1] < 1 || max($size[0], $size[1]) > self::MAX_SIDE) {
            throw new RuntimeException('Unsupported or oversized image.');
        }

        $source = @imagecreatefromstring($contents);

        if (! $source instanceof GdImage) {
            throw new RuntimeException('The image could not be decoded.');
        }

        $source = $this->orient($source, $contents, $size[2]);
        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);
        $variants = [];

        foreach (array_unique($widths) as $width) {
            $targetWidth = max(1, min($width, $sourceWidth));
            $targetHeight = max(1, (int) round($sourceHeight * $targetWidth / $sourceWidth));

            if (isset($variants[$targetWidth])) {
                continue;
            }

            $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $sourceWidth, $sourceHeight);

            ob_start();
            imagewebp($canvas, null, $quality);
            $variants[$targetWidth] = ['width' => $targetWidth, 'height' => $targetHeight, 'contents' => (string) ob_get_clean()];
        }

        ksort($variants);

        return array_values($variants);
    }

    /**
     * Applies the EXIF orientation of JPEG photos taken on phones.
     */
    private function orient(GdImage $image, string $contents, int $type): GdImage
    {
        if ($type !== IMAGETYPE_JPEG || ! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($contents));
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };

        return $rotated instanceof GdImage ? $rotated : $image;
    }
}

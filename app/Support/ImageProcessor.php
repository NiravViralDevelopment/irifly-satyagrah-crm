<?php

namespace App\Support;

use GdImage;
use Throwable;

/**
 * Re-encodes uploaded photos with GD: fixes camera rotation, drops EXIF data
 * (including GPS location), limits the size, and makes a small copy for cards.
 * Returns null when GD is missing or the file cannot be read, so the caller can
 * keep the original instead.
 */
final class ImageProcessor
{
    public const MAX_EDGE = 1920;

    public const THUMB_EDGE = 640;

    /**
     * @return array{main: string, thumb: string, width: int, height: int, extension: string}|null
     */
    public static function process(string $path): ?array
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

        $previousLimit = ini_get('memory_limit');
        self::raiseMemoryLimit('512M');

        try {
            $bytes = @file_get_contents($path);
            $source = $bytes === false ? false : @imagecreatefromstring($bytes);

            if (! $source instanceof GdImage) {
                return null;
            }

            $source = self::orient($source, $path);
            $main = self::fit($source, self::MAX_EDGE);
            $thumb = self::fit($source, self::THUMB_EDGE);

            $result = [
                'main' => self::encode($main),
                'thumb' => self::encode($thumb),
                'width' => imagesx($main),
                'height' => imagesy($main),
                'extension' => function_exists('imagewebp') ? 'webp' : 'jpg',
            ];

            return $result;
        } catch (Throwable) {
            return null;
        } finally {
            self::restoreMemoryLimit($previousLimit);
        }
    }

    /**
     * A small picture for a profile photo (square, cropped to the middle) or a
     * logo (whole, longer edge at most $edge). Null when GD cannot read it.
     *
     * @return array{data: string, extension: string}|null
     */
    public static function small(string $path, int $edge, bool $square): ?array
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

        try {
            $bytes = @file_get_contents($path);
            $source = $bytes === false ? false : @imagecreatefromstring($bytes);

            if (! $source instanceof GdImage) {
                return null;
            }

            $source = self::orient($source, $path);

            if ($square) {
                $w = imagesx($source);
                $h = imagesy($source);
                $side = min($w, $h);
                $crop = imagecrop($source, ['x' => intdiv($w - $side, 2), 'y' => intdiv($h - $side, 2), 'width' => $side, 'height' => $side]);
                $source = $crop instanceof GdImage ? $crop : $source;
            }

            return [
                'data' => self::encode(self::fit($source, $edge)),
                'extension' => function_exists('imagewebp') ? 'webp' : 'jpg',
            ];
        } catch (Throwable) {
            return null;
        }
    }

    /** Scale down so the longer edge is at most $edge pixels; never scale up. Transparent areas become white. */
    private static function fit(GdImage $image, int $edge): GdImage
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $scale = min(1, $edge / max($w, $h));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));

        $out = imagecreatetruecolor($nw, $nh);
        imagefill($out, 0, 0, (int) imagecolorallocate($out, 255, 255, 255));
        imagecopyresampled($out, $image, 0, 0, 0, 0, $nw, $nh, $w, $h);

        return $out;
    }

    private static function encode(GdImage $image): string
    {
        ob_start();
        function_exists('imagewebp') ? imagewebp($image, null, 80) : imagejpeg($image, null, 82);

        return (string) ob_get_clean();
    }

    /** Apply the EXIF orientation of phone photos before the EXIF data is dropped. */
    private static function orient(GdImage $image, string $path): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($path);
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };

        return $rotated instanceof GdImage ? $rotated : $image;
    }

    private static function raiseMemoryLimit(string $to): void
    {
        $current = ini_get('memory_limit');

        if ($current === false || $current === '-1') {
            return;
        }

        if (self::bytes($current) < self::bytes($to)) {
            ini_set('memory_limit', $to);
        }
    }

    /**
     * Put the limit back after a photo. PHP refuses a limit below what the
     * request already uses, so in that case the raised limit stays until the
     * request ends rather than failing the upload.
     */
    private static function restoreMemoryLimit(string|false $limit): void
    {
        if ($limit === false || $limit === '-1' || ini_get('memory_limit') === $limit) {
            return;
        }

        if (memory_get_usage(true) < self::bytes($limit)) {
            @ini_set('memory_limit', $limit);
        }
    }

    /** "512M" -> 536870912. */
    private static function bytes(string $value): int
    {
        return (int) $value * match (strtolower(substr($value, -1))) {
            'g' => 1024 ** 3,
            'm' => 1024 ** 2,
            'k' => 1024,
            default => 1,
        };
    }
}

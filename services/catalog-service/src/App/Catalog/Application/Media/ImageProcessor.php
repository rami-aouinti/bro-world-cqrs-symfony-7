<?php
declare(strict_types=1);

namespace App\Catalog\Application\Media;

use App\Catalog\Application\Worker\PermanentJobFailure;

final class ImageProcessor
{
    public const SIZES = ['thumbnail' => 150, 'medium' => 600, 'large' => 1200];

    /** @return iterable<string, array{data: string, width: int, height: int}> */
    public function variants(string $data): iterable
    {
        if (!function_exists('imagewebp')) {
            throw new \RuntimeException('GD WebP unavailable');
        }
        if (strlen($data) > 750000) {
            throw new PermanentJobFailure('Invalid source image');
        }
        $info = @getimagesizefromstring($data);
        if (!$info || $info[0] < 1 || $info[1] < 1 || $info[0] > 4096 || $info[1] > 4096
            || $info[0] * $info[1] > 12000000
            || !in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new PermanentJobFailure('Invalid source image');
        }
        $source = @imagecreatefromstring($data);
        if (!$source) {
            throw new \RuntimeException('Cannot decode image');
        }
        try {
            foreach (self::SIZES as $name => $max) {
                $scale = min(1, $max / max($info[0], $info[1]));
                $width = max(1, (int) round($info[0] * $scale));
                $height = max(1, (int) round($info[1] * $scale));
                $encoded = $this->resize($source, $info[0], $info[1], $width, $height);
                yield $name => ['data' => $encoded, 'width' => $width, 'height' => $height];
                unset($encoded);
            }
        } finally {
            unset($source);
        }
    }

    private function resize(\GdImage $source, int $sourceWidth, int $sourceHeight, int $width, int $height): string
    {
        $target = imagecreatetruecolor($width, $height);
        if (!$target) {
            throw new \RuntimeException('Cannot allocate image');
        }
        try {
            imagealphablending($target, false);
            imagesavealpha($target, true);
            $transparent = imagecolorallocatealpha($target, 0, 0, 0, 127);
            if ($transparent === false || !imagefill($target, 0, 0, $transparent)
                || !imagecopyresampled($target, $source, 0, 0, 0, 0, $width, $height, $sourceWidth, $sourceHeight)) {
                throw new \RuntimeException('Resize failed');
            }
            if (!ob_start()) {
                throw new \RuntimeException('Cannot allocate encoding buffer');
            }
            try {
                $ok = imagewebp($target, null, 82);
                $encoded = ob_get_contents();
            } finally {
                ob_end_clean();
            }
            if (!$ok || !is_string($encoded) || strlen($encoded) < 12 || substr($encoded, 8, 4) !== 'WEBP') {
                throw new \RuntimeException('WebP encoding failed');
            }
            return $encoded;
        } finally {
            // PHP 8 uses GdImage objects; release the target before yielding bytes.
            unset($target);
        }
    }
}

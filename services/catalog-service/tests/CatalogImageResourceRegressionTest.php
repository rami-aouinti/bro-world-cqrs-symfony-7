<?php
declare(strict_types=1);

namespace Tests;

use App\Catalog\Application\Media\ImageProcessor;
use PHPUnit\Framework\TestCase;

final class CatalogImageResourceRegressionTest extends TestCase
{
    protected function setUp(): void
    {
        if (!function_exists('imagewebp') || !function_exists('imagepng')) {
            self::markTestSkipped('GD PNG and WebP support required');
        }
    }

    private function png(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        if ($image === false) {
            throw new \RuntimeException('Cannot allocate fixture');
        }
        ob_start();
        try {
            imagepng($image);
            return (string) ob_get_contents();
        } finally {
            ob_end_clean();
            unset($image);
        }
    }

    public function testVariantsPreserveAspectRatioAndDoNotUpscale(): void
    {
        $variants = iterator_to_array((new ImageProcessor())->variants($this->png(800, 400)));
        self::assertSame(['thumbnail', 'medium', 'large'], array_keys($variants));
        foreach (['thumbnail' => [150, 75], 'medium' => [600, 300], 'large' => [800, 400]] as $name => [$width, $height]) {
            $variant = $variants[$name];
            self::assertSame($width, $variant['width']);
            self::assertSame($height, $variant['height']);
            $info = getimagesizefromstring($variant['data']);
            self::assertIsArray($info);
            self::assertSame($width, $info[0]);
            self::assertSame($height, $info[1]);
            self::assertSame('image/webp', $info['mime']);
        }
    }

    public function testOversizedPayloadIsRejected(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Invalid source image');
        iterator_to_array((new ImageProcessor())->variants(str_repeat('x', 750001)));
    }

    public function testInvalidImageIsRejected(): void
    {
        $this->expectException(\RuntimeException::class);
        iterator_to_array((new ImageProcessor())->variants('not an image'));
    }

    public function testAbandonedGeneratorPreservesOutputBufferLevel(): void
    {
        $level = ob_get_level();
        $variants = (new ImageProcessor())->variants($this->png(400, 200));
        $variants->rewind();
        self::assertSame('thumbnail', $variants->key());
        unset($variants);
        self::assertSame($level, ob_get_level());
    }
}

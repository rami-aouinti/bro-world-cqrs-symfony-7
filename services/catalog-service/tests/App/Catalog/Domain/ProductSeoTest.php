<?php
declare(strict_types=1);
namespace Tests\App\Catalog\Domain;
use App\Catalog\Application\Content\ProductSeo;
use PHPUnit\Framework\TestCase;
final class ProductSeoTest extends TestCase {
 public function testSlug():void{self::assertSame('iphone-6-pro',ProductSeo::slug('iPhone 6 / Pro'));self::assertSame('product',ProductSeo::slug('!!!'));self::assertLessThanOrEqual(100,strlen(ProductSeo::slug(str_repeat('a',200))));}
}

<?php
declare(strict_types=1);
namespace Tests;
use App\Integration\Application\ProductMapper;
use PHPUnit\Framework\TestCase;
final class ProductMapperTest extends TestCase
{
    public function testJsonApiProduct(): void
    {
        $mapped=(new ProductMapper())->map(['id'=>str_repeat('a',32),'attributes'=>['productNumber'=>'SKU-1','name'=>'Example','stock'=>10,'active'=>true]]);
        self::assertSame('SKU-1',$mapped['sku']);
        self::assertSame(10,$mapped['stock']);
        self::assertTrue($mapped['active']);
    }
    public function testMissingSkuRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new ProductMapper())->map(['id'=>str_repeat('a',32)]);
    }
}

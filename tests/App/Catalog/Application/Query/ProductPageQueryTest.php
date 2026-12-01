<?php
declare(strict_types=1);
namespace Tests\App\Catalog\Application\Query;
use App\Catalog\Application\Query\ProductPageQuery;
use PHPUnit\Framework\TestCase;
final class ProductPageQueryTest extends TestCase
{
    public function testValidFilters(): void { $q = new ProductPageQuery(2,20,'published','EUR',100,500,'price_asc'); self::assertSame(2,$q->page); }
    public function testCurrencyRequired(): void { $this->expectException(\InvalidArgumentException::class); new ProductPageQuery(minCents:100); }
    public function testInvalidWindow(): void { $this->expectException(\InvalidArgumentException::class); new ProductPageQuery(101,100); }
    public function testInvalidSort(): void { $this->expectException(\InvalidArgumentException::class); new ProductPageQuery(sort:'unknown'); }
}

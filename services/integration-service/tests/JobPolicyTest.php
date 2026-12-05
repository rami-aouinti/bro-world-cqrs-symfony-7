<?php
declare(strict_types=1);
namespace Tests;
use App\Integration\Application\JobPolicy;
use PHPUnit\Framework\TestCase;
final class JobPolicyTest extends TestCase
{
    public function testBackoff(): void
    {
        self::assertSame([15,30,60,120,240],array_map(JobPolicy::delay(...),[1,2,3,4,5]));
        self::assertLessThanOrEqual(900,JobPolicy::delay(100));
    }
    public function testOnlyImplementedOperationsAllowed(): void
    {
        self::assertSame('connection.probe',JobPolicy::operation('connection.probe'));
        self::assertSame('products.preview',JobPolicy::operation('products.preview'));
        self::assertSame('products.stage',JobPolicy::operation('products.stage'));
        self::assertSame('products.delta',JobPolicy::operation('products.delta'));
        $this->expectException(\InvalidArgumentException::class);
        JobPolicy::operation('products.import');
    }
}

<?php
declare(strict_types=1);
namespace Tests;
use App\Procurement\Domain\ReorderPolicy;
use PHPUnit\Framework\TestCase;
final class ReorderPolicyTest extends TestCase
{
    public function testThresholdAndClosedStock(): void
    {
        self::assertSame(92,ReorderPolicy::suggested(8,10,100,false));
        self::assertSame(90,ReorderPolicy::suggested(10,10,100,false));
        self::assertSame(0,ReorderPolicy::suggested(11,10,100,false));
        self::assertSame(0,ReorderPolicy::suggested(8,10,100,true));
    }
    public function testInvalidTarget(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        ReorderPolicy::validate(10,10);
    }
}

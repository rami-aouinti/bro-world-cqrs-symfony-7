<?php
declare(strict_types=1);
namespace Tests;
use App\Loyalty\Domain\PointsPolicy;
use PHPUnit\Framework\TestCase;
final class PointsPolicyTest extends TestCase
{
    public function testNetPointsAndRounding(): void
    {
        self::assertSame(250,PointsPolicy::calculate('EUR',25099,0));
        self::assertSame(170,PointsPolicy::calculate('EUR',25099,8000));
        self::assertSame(0,PointsPolicy::calculate('EUR',0,8000));
        self::assertSame(0,PointsPolicy::calculate('EUR',25099,25099));
        self::assertSame(0,PointsPolicy::calculate('USD',25099,0));
    }
}

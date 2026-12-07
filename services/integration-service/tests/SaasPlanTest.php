<?php
declare(strict_types=1);

namespace Tests;

use App\Integration\Application\Saas\Plan;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SaasPlanTest extends TestCase
{
    public static function plans(): iterable
    {
        yield 'starter' => [Plan::Starter, 4900, 1, 1000];
        yield 'professional' => [Plan::Professional, 14900, 5, 20000];
        yield 'enterprise' => [Plan::Enterprise, 49900, 25, 100000];
    }

    #[DataProvider('plans')]
    public function testPlanLimits(Plan $plan, int $price, int $connections, int $products): void
    {
        self::assertSame($price, $plan->monthlyPriceInCents());
        self::assertSame($connections, $plan->connectorLimit());
        self::assertSame($products, $plan->productLimit());
        self::assertTrue($plan->permitsAnotherConnection(0));
        self::assertTrue($plan->permitsAnotherConnection($connections - 1));
        self::assertFalse($plan->permitsAnotherConnection($connections));
        self::assertFalse($plan->permitsAnotherConnection($connections + 1));
    }

    public function testNegativeUsageIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Plan::Starter->permitsAnotherConnection(-1);
    }
}

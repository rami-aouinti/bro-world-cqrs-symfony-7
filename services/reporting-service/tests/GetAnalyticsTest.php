<?php

declare(strict_types=1);

namespace Tests;

use App\Reporting\Application\Analytics\GetAnalytics;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class GetAnalyticsTest extends TestCase
{
    private const RANGE = ['from' => '2026-01-01', 'to' => '2027-01-01'];

    public function testParsesComparisonWithIndependentPeriod(): void
    {
        $query = GetAnalytics::fromParameters(self::RANGE + [
            'group' => 'year', 'currency' => 'EUR', 'compareFrom' => '2025-01-01', 'compareTo' => '2026-01-01',
        ]);

        self::assertSame('year', $query->group);
        self::assertSame('EUR', $query->currency);
        self::assertSame('2025-01-01', $query->comparison?->from);
    }

    #[DataProvider('invalidFilters')]
    public function testRejectsInvalidFilters(array $filters): void
    {
        $this->expectException(\InvalidArgumentException::class);

        GetAnalytics::fromParameters(array_replace(self::RANGE, $filters));
    }

    public static function invalidFilters(): iterable
    {
        yield 'partial comparison' => [['compareFrom' => '2025-01-01']];
        yield 'reversed comparison' => [['compareFrom' => '2026-01-01', 'compareTo' => '2025-01-01']];
        yield 'invalid group' => [['group' => 'week']];
        yield 'non-scalar currency' => [['currency' => ['EUR']]];
    }
}

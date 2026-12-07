<?php

declare(strict_types=1);

namespace Tests;

use App\Cart\Domain\RfmSegment;
use PHPUnit\Framework\TestCase;

final class RfmSegmentTest extends TestCase
{
    public function testClassificationAndBoundaries(): void
    {
        foreach ([
            [29, 3, 50000, RfmSegment::Champions],
            [30, 3, 50000, RfmSegment::Loyal],
            [10, 3, 49999, RfmSegment::Loyal],
            [29, 1, 1000, RfmSegment::NewBuyer],
            [30, 1, 1000, RfmSegment::Occasional],
            [89, 2, 1000, RfmSegment::Occasional],
            [90, 5, 90000, RfmSegment::AtRisk],
            [179, 1, 1000, RfmSegment::AtRisk],
            [180, 5, 90000, RfmSegment::Inactive],
        ] as [$days, $count, $gross, $expected]) {
            self::assertSame($expected, RfmSegment::classify($days, $count, $gross, 50000));
        }
    }

    public function testInvalidCountersAreRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        RfmSegment::classify(-1, 1, 100, 50000);
    }
}

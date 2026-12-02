<?php

declare(strict_types=1);

namespace Tests;

use App\Billing\Domain\CreditNote\CreditAllocation;
use PHPUnit\Framework\TestCase;

final class CreditAllocationTest extends TestCase
{
    public function testFullCreditMatchesOriginalTaxAcrossPartialCredits(): void
    {
        $line = ['net_minor' => 3, 'tax_basis_points' => 1900];

        self::assertSame(['net_minor' => 1, 'tax_minor' => 0], CreditAllocation::calculate($line, 0, 1));
        self::assertSame(['net_minor' => 1, 'tax_minor' => 0], CreditAllocation::calculate($line, 1, 1));
        self::assertSame(['net_minor' => 1, 'tax_minor' => 1], CreditAllocation::calculate($line, 2, 1));
    }

    public function testRejectsCreditAboveRemainingNet(): void
    {
        $this->expectException(\DomainException::class);

        CreditAllocation::calculate(['net_minor' => 100, 'tax_basis_points' => 1900], 91, 10);
    }
}

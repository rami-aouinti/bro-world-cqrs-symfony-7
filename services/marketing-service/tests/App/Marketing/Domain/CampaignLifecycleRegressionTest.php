<?php

declare(strict_types=1);

namespace Tests\App\Marketing\Domain;

use App\Marketing\Domain\Campaign;
use App\Marketing\Domain\CampaignStatus;
use PHPUnit\Framework\TestCase;

final class CampaignLifecycleRegressionTest extends TestCase
{
    public function testTransitionMatrixRemainsCompatible(): void
    {
        $allowed = [
            'draft' => ['active', 'cancelled'],
            'active' => ['paused', 'completed'],
            'paused' => ['active', 'cancelled'],
            'completed' => [],
            'cancelled' => [],
        ];

        foreach (CampaignStatus::cases() as $source) {
            foreach (CampaignStatus::cases() as $target) {
                self::assertSame(
                    in_array($target->value, $allowed[$source->value], true),
                    $source->canTransitionTo($target)
                );
            }
        }
        Campaign::transition('draft', 'active');
    }

    public function testUnknownStatusIsRejected(): void
    {
        $this->expectException(\DomainException::class);
        Campaign::transition('unknown', 'active');
    }

    public function testTerminalStatusIsRejected(): void
    {
        $this->expectException(\DomainException::class);
        Campaign::transition('completed', 'active');
    }
}

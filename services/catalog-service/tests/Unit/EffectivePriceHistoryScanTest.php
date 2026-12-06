<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Catalog\Application\Pricing\EffectivePriceHistory;
use App\Catalog\Application\Pricing\ManagePricing;
use App\Catalog\Infrastructure\Reliability\PricingOutbox;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;

final class EffectivePriceHistoryScanTest extends TestCase
{
    public function testTargetedScanWithNoCandidatesDoesNotOpenTransactions(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::never())->method('transactional');
        $db->expects(self::once())->method('fetchFirstColumn')
            ->willReturnCallback(static function (string $sql, array $params): array {
                self::assertStringContainsString('h.id IS NULL', $sql);
                self::assertStringContainsString('h.base_cents<>p.cents', $sql);
                self::assertStringContainsString('h.currency<>p.currency', $sql);
                self::assertStringContainsString('h.effective_cents<>p.cents', $sql);
                self::assertStringContainsString('h.promotion_id IS NOT NULL', $sql);
                self::assertStringContainsString('promo.starts_at<=?', $sql);
                self::assertStringContainsString('promo.ends_at>?', $sql);
                self::assertSame('', $params[0]);
                self::assertSame($params[1], $params[2]);
                return [];
            });
        $history = new EffectivePriceHistory($db, new ManagePricing($db), new PricingOutbox($db));
        self::assertSame(['scanned'=>0,'changes'=>0,'mode'=>'targeted'], $history->scan(100, true));
    }

    public function testFullScanRemainsDefault(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::once())->method('fetchFirstColumn')
            ->with("SELECT id FROM catalog_products WHERE status='published' AND id>? ORDER BY id LIMIT 100", [''])
            ->willReturn([]);
        $history = new EffectivePriceHistory($db, new ManagePricing($db), new PricingOutbox($db));
        self::assertSame(['scanned'=>0,'changes'=>0,'mode'=>'full'], $history->scan());
    }

    public function testInvalidBatchFailsBeforeDatabaseAccess(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::never())->method('fetchFirstColumn');
        $history = new EffectivePriceHistory($db, new ManagePricing($db), new PricingOutbox($db));
        $this->expectException(\InvalidArgumentException::class);
        $history->scan(501, true);
    }
}

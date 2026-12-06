<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Catalog\Infrastructure\ReadModel\PublicProductBatch;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;

final class PublicProductBatchMediaTest extends TestCase
{
    private const FIRST = '9c055b26-41b8-4c79-8fd5-b45237bef301';
    private const SECOND = '9c055b26-41b8-4c79-8fd5-b45237bef302';
    private const NOW = '2026-12-06 20:00:00';

    public function testEmptyPageDoesNotQueryDatabase(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::never())->method('fetchAllAssociative');
        self::assertSame([], (new PublicProductBatch($db))->load([], self::NOW));
    }

    public function testPageWithoutUploadedMediaSkipsResponsiveQuery(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::exactly(7))->method('fetchAllAssociative')
            ->willReturnCallback(static function (string $sql, array $params): array {
                self::assertStringNotContainsString('catalog_media_variants', $sql);
                return [];
            });
        self::assertSame([self::FIRST => [], self::SECOND => []],
            (new PublicProductBatch($db))->load([self::FIRST, self::SECOND], self::NOW));
    }

    public function testResponsiveQueryUsesOnlyProductsWithReadyMedia(): void
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::exactly(8))->method('fetchAllAssociative')
            ->willReturnCallback(static function (string $sql, array $params): array {
                if (str_contains($sql, 'catalog_media_variants')) {
                    self::assertSame([self::FIRST], $params);
                    self::assertStringContainsString('IN (?)', $sql);
                    return [['product_id' => self::FIRST, 'id' => 'image-a', 'size_name' => 'small', 'width' => 320]];
                }
                if (str_contains($sql, 'FROM catalog_media WHERE')) {
                    return [['product_id' => self::FIRST, 'id' => 'image-a']];
                }
                if (str_contains($sql, 'catalog_promotions')) {
                    self::assertSame([self::FIRST, self::SECOND, self::NOW, self::NOW], $params);
                }
                return [];
            });
        $result = (new PublicProductBatch($db))->load([self::FIRST, self::SECOND], self::NOW);
        self::assertSame([['id' => 'image-a']], $result[self::FIRST]['media']);
        self::assertSame('small', $result[self::FIRST]['responsive'][0]['size_name']);
        self::assertSame([], $result[self::SECOND]);
    }
}

<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Cart\Infrastructure\CustomerCart;
use App\Cart\Infrastructure\CustomerSegments;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;

final class CartPersistencePerformanceTest extends TestCase
{
    private function connection(): Connection
    {
        $db = $this->createMock(Connection::class);
        $db->expects(self::once())->method('transactional')
            ->willReturnCallback(static fn (callable $work) => $work($db));
        return $db;
    }

    public function testUnchangedCartReusesLockedRowEvenWithStaleClientVersion(): void
    {
        $db = $this->connection();
        $items = [['id'=>'00000000-0000-4000-8000-000000000001','quantity'=>2]];
        $owner = str_repeat('a',64);
        $timestamp = '2026-01-01 10:00:00.000000';
        $db->expects(self::once())->method('executeStatement')->willReturn(0);
        $db->expects(self::once())->method('fetchAssociative')
            ->with(self::stringContains('FOR UPDATE'), [$owner])
            ->willReturn(['items'=>json_encode($items, JSON_THROW_ON_ERROR),'version'=>'3','updated_at'=>$timestamp]);
        self::assertSame(
            ['items'=>$items,'version'=>3,'updated_at'=>$timestamp],
            (new CustomerCart($db))->write($owner,['items'=>$items,'version'=>1])
        );
    }

    public function testChangedCartWithStaleVersionIsRejectedWithoutUpdate(): void
    {
        $db = $this->connection();
        $db->expects(self::once())->method('executeStatement')->willReturn(0);
        $db->expects(self::once())->method('fetchAssociative')
            ->willReturn(['items'=>'[]','version'=>'3','updated_at'=>'2026-01-01 10:00:00']);
        $this->expectException(\DomainException::class);
        (new CustomerCart($db))->write(str_repeat('a',64),[
            'items'=>[['id'=>'00000000-0000-4000-8000-000000000001','quantity'=>1]],
            'version'=>1,
        ]);
    }

    public function testEmptySegmentSkipsPageQuery(): void
    {
        $db = $this->connection();
        $db->expects(self::once())->method('fetchOne')->willReturn('0');
        $db->expects(self::never())->method('fetchAllAssociative');
        $result = (new CustomerSegments($db))->read('all','EUR',30,100,1,20);
        self::assertSame([], $result['items']);
        self::assertSame(0, $result['total']);
    }

    public function testOffsetBeyondSegmentTotalSkipsPageQuery(): void
    {
        $db = $this->connection();
        $db->expects(self::once())->method('fetchOne')->willReturn('20');
        $db->expects(self::never())->method('fetchAllAssociative');
        $result = (new CustomerSegments($db))->read('all','EUR',30,100,2,20);
        self::assertSame([], $result['items']);
        self::assertSame(20, $result['total']);
        self::assertSame(2, $result['page']);
    }

    public function testNonemptySegmentKeepsCurrencyAndPagination(): void
    {
        $db = $this->connection();
        $db->expects(self::once())->method('fetchOne')
            ->with(self::stringContains('gross_minor>=?'), ['EUR',100])
            ->willReturn('21');
        $db->expects(self::once())->method('fetchAllAssociative')
            ->with(self::stringContains('LIMIT 20 OFFSET 20'), ['EUR',100])
            ->willReturn([['order_count'=>'2','gross_minor'=>'150','first_paid_at'=>'2026-01-01','last_paid_at'=>'2026-01-02']]);
        $result = (new CustomerSegments($db))->read('vip','EUR',30,100,2,20);
        self::assertSame(150, $result['items'][0]['gross_minor']);
        self::assertSame(2, $result['items'][0]['order_count']);
        self::assertSame(21, $result['total']);
    }
}

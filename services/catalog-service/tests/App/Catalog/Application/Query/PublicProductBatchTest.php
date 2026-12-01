<?php
declare(strict_types=1);
namespace Tests\App\Catalog\Application\Query;
use App\Catalog\Infrastructure\ReadModel\PublicProductBatch;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
final class PublicProductBatchTest extends TestCase {
 public function testEmptyPageDoesNotQuery():void{
  $db=$this->createMock(Connection::class);
  $db->expects(self::never())->method('fetchAllAssociative');
  self::assertSame([], (new PublicProductBatch($db))->load([],'2026-12-01 00:00:00'));
 }
 public function testEightQueriesForFiftyProducts():void{
  $db=$this->createMock(Connection::class);
  $ids=array_map(static fn($n)=>sprintf('00000000-0000-4000-8000-%012d',$n),range(1,50));
  $db->expects(self::exactly(8))->method('fetchAllAssociative')->willReturn([]);
  $result=(new PublicProductBatch($db))->load($ids,'2026-12-01 00:00:00');
  self::assertCount(50,$result);
  self::assertSame([],$result[$ids[0]]);
 }
 public function testLimit():void{
  $db=$this->createMock(Connection::class);
  $db->expects(self::never())->method('fetchAllAssociative');
  $this->expectException(\InvalidArgumentException::class);
  (new PublicProductBatch($db))->load(array_map('strval',range(1,51)),'2026-12-01 00:00:00');
 }
}

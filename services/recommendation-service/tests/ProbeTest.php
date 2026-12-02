<?php
declare(strict_types=1);
namespace Tests;
use App\Recommendation\Domain\{Probe,ProbeRecorded};
use PHPUnit\Framework\TestCase;
final class ProbeTest extends TestCase {
 public function testRecordsEvent():void{$id='1a78e313-1234-4567-8123-123456789abc';$p=Probe::record($id);self::assertSame($id,$p->getAggregateRootId());$events=iterator_to_array($p->getUncommittedEvents());self::assertCount(1,$events);self::assertInstanceOf(ProbeRecorded::class,$events[0]->getPayload());}
 public function testInvalidId():void{$this->expectException(\InvalidArgumentException::class);Probe::record('invalid');}
}

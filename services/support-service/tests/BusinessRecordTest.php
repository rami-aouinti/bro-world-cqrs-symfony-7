<?php
declare(strict_types=1);
namespace Tests;
use App\Support\Domain\Ticket;
use PHPUnit\Framework\TestCase;
final class BusinessRecordTest extends TestCase
{
    public function testTransition():void { Ticket::transition('open','in_progress'); self::assertTrue(true); }
    public function testInvalidTransition():void { $this->expectException(\DomainException::class); Ticket::transition('open','unknown'); }
    public function testInvalidPayload():void { $this->expectException(\InvalidArgumentException::class); Ticket::validate([]); }
}

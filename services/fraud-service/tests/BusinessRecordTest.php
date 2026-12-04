<?php
declare(strict_types=1);
namespace Tests;
use App\Fraud\Domain\RiskAssessment;
use PHPUnit\Framework\TestCase;
final class BusinessRecordTest extends TestCase
{
    public function testTransition():void { RiskAssessment::transition('pending','reviewed'); self::assertTrue(true); }
    public function testInvalidTransition():void { $this->expectException(\DomainException::class); RiskAssessment::transition('pending','unknown'); }
    public function testInvalidPayload():void { $this->expectException(\InvalidArgumentException::class); RiskAssessment::validate([]); }
}

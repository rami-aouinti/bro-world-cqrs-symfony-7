<?php
declare(strict_types=1);
namespace Tests;
use App\Marketing\Domain\CampaignMetrics;
use PHPUnit\Framework\TestCase;
final class CampaignMetricsTest extends TestCase {
 public function testAllowedEvents():void{self::assertSame('impressions',CampaignMetrics::event('impression'));self::assertSame('clicks',CampaignMetrics::event('click'));self::assertSame(30,CampaignMetrics::period('30'));}
 public function testRejectsUnknownEvent():void{$this->expectException(\InvalidArgumentException::class);CampaignMetrics::event('unknown');}
 public function testRejectsInvalidPeriod():void{$this->expectException(\InvalidArgumentException::class);CampaignMetrics::period('1000');}
}

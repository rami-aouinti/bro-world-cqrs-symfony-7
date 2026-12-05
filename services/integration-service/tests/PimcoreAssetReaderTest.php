<?php
declare(strict_types=1);
namespace Tests;
use App\Integration\Infrastructure\Connector\PimcoreAssetReader;
use PHPUnit\Framework\TestCase;
final class PimcoreAssetReaderTest extends TestCase
{
 public function testSameOrigin():void{self::assertSame('/assets/a.png',PimcoreAssetReader::path('https://pim.example.com','https://pim.example.com/assets/a.png'));}
 public function testExternalHostRejected():void{$this->expectException(\InvalidArgumentException::class);PimcoreAssetReader::path('https://pim.example.com','https://other.example.com/a.png');}
 public function testTraversalRejected():void{$this->expectException(\InvalidArgumentException::class);PimcoreAssetReader::path('https://pim.example.com','/assets/../a.png');}
}

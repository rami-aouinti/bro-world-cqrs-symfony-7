<?php
declare(strict_types=1);
namespace Tests;
use App\Integration\Application\ProductMapper;
use App\Integration\Infrastructure\Connector\PimcoreProductReader;
use PHPUnit\Framework\TestCase;
final class PimcorePriceMappingTest extends TestCase
{
 public function testPricePassesThroughReaderAndMapper():void{
  $response=['data'=>['getProductListing'=>['edges'=>[['node'=>['id'=>42,'sku'=>'SKU42','name'=>'Item','priceCents'=>1299,'currency'=>'EUR']]]]]];
  $rows=PimcoreProductReader::normalize($response,25);
  self::assertSame(['cents'=>1299,'currency'=>'EUR'],(new ProductMapper())->map($rows[0])['external_price']);
 }
 public function testInvalidPriceIsNotStaged():void{
  $row=['id'=>str_repeat('a',32),'productNumber'=>'SKU42','external_price'=>['cents'=>12.99,'currency'=>'EUR']];
  self::assertArrayNotHasKey('external_price',(new ProductMapper())->map($row));
 }
}

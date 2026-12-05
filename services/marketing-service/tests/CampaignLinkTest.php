<?php
declare(strict_types=1);
namespace Tests;
use App\Marketing\Domain\CampaignLink;
use PHPUnit\Framework\TestCase;
final class CampaignLinkTest extends TestCase{
 public function testSameOriginOnly():void{
  $origin='https://shop.example.com';
  self::assertTrue(CampaignLink::allowed($origin.'/catalog',$origin));
  foreach(['https://shop.example.com.evil.test/catalog',$origin.'/api/marketing/public/newsletter/click/x',$origin.'/catalog?email=x',$origin.'/catalog#x',$origin.'/../catalog',$origin.'/\\catalog','http://shop.example.com/catalog'] as $url)self::assertFalse(CampaignLink::allowed($url,$origin));
 }
 public function testSharedLinkIdentity():void{
  $a=CampaignLink::id('plan','A',1,'https://shop.example.com/catalog');
  self::assertSame($a,CampaignLink::id('plan','A',1,'https://shop.example.com/catalog'));
  self::assertNotSame($a,CampaignLink::id('plan','B',1,'https://shop.example.com/catalog'));
 }
}

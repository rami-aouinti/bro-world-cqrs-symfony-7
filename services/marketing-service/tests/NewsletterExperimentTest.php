<?php
declare(strict_types=1);
namespace Tests;
use App\Marketing\Domain\NewsletterExperiment;
use PHPUnit\Framework\TestCase;
final class NewsletterExperimentTest extends TestCase{
 public function testStableAssignment():void{$v=NewsletterExperiment::variant('plan','subscriber',50);self::assertContains($v,['A','B']);self::assertSame($v,NewsletterExperiment::variant('plan','subscriber',50));}
 public function testDistribution():void{$b=0;for($i=0;$i<10000;$i++)if(NewsletterExperiment::variant('plan',(string)$i,30)==='B')$b++;self::assertGreaterThan(2700,$b);self::assertLessThan(3300,$b);}
 public function testWeightValidation():void{$this->expectException(\InvalidArgumentException::class);NewsletterExperiment::weight(100);}
 public function testPayload():void{$a=['locale'=>'de','subject'=>'A','experiment'=>['variant_b'=>['locale'=>'de','subject'=>'B']]];self::assertSame('A',NewsletterExperiment::payload($a,'A')['subject']);self::assertSame('B',NewsletterExperiment::payload($a,'B')['subject']);}
 public function testMissingSnapshotFailsClosed():void{$this->expectException(\RuntimeException::class);NewsletterExperiment::payload(['locale'=>'de'],'B');}
}

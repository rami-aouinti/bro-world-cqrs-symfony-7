<?php
declare(strict_types=1);
namespace Tests;
use App\Marketing\Domain\WelcomeWorkflow;
use PHPUnit\Framework\TestCase;
final class WelcomeWorkflowTest extends TestCase{
 private function graph():array{return ['nodes'=>[['id'=>'a','type'=>'newsletter_confirmed'],['id'=>'b','type'=>'wait','config'=>['minutes'=>60]],['id'=>'c','type'=>'send_email','config'=>['template_id'=>'12345678-1234-4234-8234-123456789abc']]],'edges'=>[['source'=>'a','target'=>'b'],['source'=>'b','target'=>'c']]];}
 public function testCompile():void{self::assertSame(['template_id'=>'12345678-1234-4234-8234-123456789abc','delay_minutes'=>60],WelcomeWorkflow::compile($this->graph()));}
 public function testUnsupportedTrigger():void{$g=$this->graph();$g['nodes'][0]['type']='cart_inactive';$this->expectException(\InvalidArgumentException::class);WelcomeWorkflow::compile($g);}
 public function testMultipleEmailsRejected():void{$g=$this->graph();$g['nodes'][]=['id'=>'d','type'=>'send_email','config'=>$g['nodes'][2]['config']];$g['edges'][]=['source'=>'c','target'=>'d'];$this->expectException(\InvalidArgumentException::class);WelcomeWorkflow::compile($g);}
}

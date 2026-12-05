<?php
declare(strict_types=1);
namespace Tests;
use App\Marketing\Domain\WelcomeWorkflow;
use PHPUnit\Framework\TestCase;
final class LocaleBranchWorkflowTest extends TestCase{
 private function graph():array{return ['nodes'=>[['id'=>'a','type'=>'newsletter_confirmed'],['id'=>'b','type'=>'locale_branch','config'=>['locale'=>'de','yes_template_id'=>'12345678-1234-4234-8234-123456789abc','no_template_id'=>null]]],'edges'=>[['source'=>'a','target'=>'b']]];}
 public function testCompileBranch():void{$r=WelcomeWorkflow::compile($this->graph());self::assertSame('de',$r['branch']['locale']);self::assertNull($r['branch']['no_template_id']);self::assertSame(0,$r['delay_minutes']);}
 public function testInvalidLocale():void{$g=$this->graph();$g['nodes'][1]['config']['locale']='xx';$this->expectException(\InvalidArgumentException::class);WelcomeWorkflow::compile($g);}
 public function testBranchMustBeTerminal():void{$g=$this->graph();$g['nodes'][]=['id'=>'c','type'=>'wait','config'=>['minutes'=>5]];$g['edges'][]=['source'=>'b','target'=>'c'];$this->expectException(\InvalidArgumentException::class);WelcomeWorkflow::compile($g);}
}

<?php
declare(strict_types=1);
namespace Tests;
use App\Marketing\Domain\WorkflowGraph;
use PHPUnit\Framework\TestCase;
final class WorkflowGraphTest extends TestCase{
 private function graph():array{return ['nodes'=>[['id'=>'a','type'=>'cart_inactive'],['id'=>'b','type'=>'wait','config'=>['minutes'=>60]],['id'=>'c','type'=>'send_email','config'=>['template_id'=>'12345678-1234-4234-8234-123456789abc']]],'edges'=>[['source'=>'a','target'=>'b'],['source'=>'b','target'=>'c']]];}
 public function testValid():void{self::assertCount(3,WorkflowGraph::validate($this->graph())['nodes']);}
 public function testDisconnectedRejected():void{$g=$this->graph();array_pop($g['edges']);$this->expectException(\InvalidArgumentException::class);WorkflowGraph::validate($g);}
 public function testCycleRejected():void{$g=$this->graph();$g['edges'][]=['source'=>'c','target'=>'a'];$this->expectException(\InvalidArgumentException::class);WorkflowGraph::validate($g);}
 public function testInvalidDelayRejected():void{$g=$this->graph();$g['nodes'][1]['config']['minutes']=0;$this->expectException(\InvalidArgumentException::class);WorkflowGraph::validate($g);}
}

<?php
declare(strict_types=1);
namespace App\Marketing\Domain;
final class WelcomeWorkflow{
 public static function compile(array $graph):array{
  $g=WorkflowGraph::validate($graph);$map=array_column($g['nodes'],null,'id');$next=array_column($g['edges'],'target','source');$trigger=null;
  foreach($g['nodes'] as $n)if($n['type']==='newsletter_confirmed')$trigger=$n['id'];
  if($trigger===null)throw new \InvalidArgumentException('Only newsletter confirmation workflows can be activated');
  $delay=0;$template=null;$id=$next[$trigger]??null;
  while($id!==null){$node=$map[$id];if($template!==null)throw new \InvalidArgumentException('Email must be the final step');
   if($node['type']==='wait')$delay+=$node['config']['minutes'];
   elseif($node['type']==='send_email')$template=$node['config']['template_id'];
   else throw new \InvalidArgumentException('Unsupported execution step');
   $id=$next[$id]??null;
  }
  if($template===null||$delay>10080)throw new \InvalidArgumentException('One final email and at most seven days of delay required');
  return ['template_id'=>$template,'delay_minutes'=>$delay];
 }
}

<?php
declare(strict_types=1);
namespace App\Marketing\Domain;
final class WorkflowGraph{
 public static function validate(array $graph):array{
  $nodes=$graph['nodes']??null;$edges=$graph['edges']??null;
  if(!is_array($nodes)||!array_is_list($nodes)||count($nodes)<1||count($nodes)>30||!is_array($edges)||!array_is_list($edges)||count($edges)>29)throw new \InvalidArgumentException('Invalid graph size');
  $map=[];$clean=[];$triggers=[];$actions=0;
  foreach($nodes as $n){
   if(!is_array($n))throw new \InvalidArgumentException('Invalid node');
   $id=$n['id']??null;$type=$n['type']??null;$cfg=$n['config']??[];$x=$n['x']??0;$y=$n['y']??0;
   if(!is_string($id)||!preg_match('/^[a-zA-Z0-9_-]{1,64}$/D',$id)||isset($map[$id])||!is_string($type)||!is_array($cfg)||!is_int($x)||!is_int($y)||abs($x)>10000||abs($y)>10000)throw new \InvalidArgumentException('Invalid node fields');
   $config=match($type){
    'newsletter_confirmed','cart_inactive','purchase_paid'=>[],
    'wait'=>self::wait($cfg),
    'send_email'=>self::email($cfg),
    'locale_branch'=>self::branch($cfg),
    default=>throw new \InvalidArgumentException('Unsupported node type'),
   };
   if(in_array($type,['newsletter_confirmed','cart_inactive','purchase_paid'],true))$triggers[]=$id;
   if(in_array($type,['send_email','locale_branch'],true))$actions++;
   $map[$id]=$type;$clean[]=['id'=>$id,'type'=>$type,'config'=>$config,'x'=>$x,'y'=>$y];
  }
  if(count($triggers)!==1||$actions<1)throw new \InvalidArgumentException('Exactly one trigger and at least one action required');
  $next=[];$incoming=[];$links=[];
  foreach($edges as $e){
   if(!is_array($e))throw new \InvalidArgumentException('Invalid edge');
   $a=$e['source']??null;$b=$e['target']??null;
   if(!is_string($a)||!is_string($b)||!isset($map[$a],$map[$b])||$a===$b||isset($next[$a])||isset($incoming[$b])||$b===$triggers[0])throw new \InvalidArgumentException('Only a linear workflow is supported');
   $next[$a]=$b;$incoming[$b]=$a;$links[]=['source'=>$a,'target'=>$b];
  }
  $visited=[];$id=$triggers[0];
  while($id!==null){if(isset($visited[$id]))throw new \InvalidArgumentException('Cycle detected');$visited[$id]=true;$id=$next[$id]??null;}
  if(count($visited)!==count($map))throw new \InvalidArgumentException('All nodes must connect to trigger');
  return ['nodes'=>$clean,'edges'=>$links];
 }
 public static function branch(array $c):array{
  $locale=$c['locale']??null;$yes=$c['yes_template_id']??null;$no=$c['no_template_id']??null;
  if(!in_array($locale,['en','de','fr','ar'],true)||!is_string($yes)||!\Ramsey\Uuid\Uuid::isValid($yes)||($no!==null&&(!is_string($no)||!\Ramsey\Uuid\Uuid::isValid($no))))throw new \InvalidArgumentException('Invalid locale condition');
  return ['locale'=>$locale,'yes_template_id'=>$yes,'no_template_id'=>$no];
 }
 private static function wait(array $c):array{$n=$c['minutes']??null;if(!is_int($n)||$n<1||$n>10080)throw new \InvalidArgumentException('Wait must be 1–10080 minutes');return ['minutes'=>$n];}
 private static function email(array $c):array{$id=$c['template_id']??null;if(!is_string($id)||!\Ramsey\Uuid\Uuid::isValid($id))throw new \InvalidArgumentException('Email template required');return ['template_id'=>$id];}
}

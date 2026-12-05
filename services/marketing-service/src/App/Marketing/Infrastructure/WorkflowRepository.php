<?php
declare(strict_types=1);
namespace App\Marketing\Infrastructure;
use App\Marketing\Domain\WorkflowGraph;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
final readonly class WorkflowRepository{
 public function __construct(private Connection $db){}
 private function row(array $r):array{$r['graph']=json_decode($r['graph'],true,32,JSON_THROW_ON_ERROR);$r['version']=(int)$r['version'];$r['enabled']=(bool)$r['enabled'];unset($r['activation_payload']);return $r;}
 public function list():array{return ['execution_enabled'=>WorkflowExecution::enabled(),'items'=>array_map($this->row(...),$this->db->fetchAllAssociative('SELECT * FROM marketing_workflows ORDER BY updated_at DESC,id LIMIT 100'))];}
 public function save(string $id,array $input):array{
  $name=$input['name']??null;$version=$input['version']??null;
  if(!Uuid::isValid($id)||!is_string($name)||trim($name)===''||mb_strlen($name)>120||!is_int($version)||$version<0||!is_array($input['graph']??null))throw new \InvalidArgumentException('Invalid workflow');
  $graph=WorkflowGraph::validate($input['graph']);
  foreach($graph['nodes'] as $node)if($node['type']==='send_email'&&!$this->db->fetchOne('SELECT 1 FROM newsletter_templates WHERE id=?',[$node['config']['template_id']]))throw new \InvalidArgumentException('Template not found');
  foreach($graph['nodes'] as $node)if($node['type']==='locale_branch')foreach([$node['config']['yes_template_id'],$node['config']['no_template_id']] as $template)if($template!==null&&!$this->db->fetchOne('SELECT 1 FROM newsletter_templates WHERE id=?',[$template]))throw new \InvalidArgumentException('Template not found');
  return $this->db->transactional(function()use($id,$name,$version,$graph):array{
   $r=$this->db->fetchAssociative('SELECT * FROM marketing_workflows WHERE id=? FOR UPDATE',[$id]);
   if($r&&(bool)$r['enabled'])throw new \DomainException('Disable workflow before editing');
   if(($r?(int)$r['version']:0)!==$version)throw new \DomainException('Workflow version conflict');
   $json=json_encode($graph,JSON_THROW_ON_ERROR);
   if(!$r)$this->db->executeStatement('INSERT INTO marketing_workflows(id,name,graph,version,created_at,updated_at) VALUES(?,?,?,1,UTC_TIMESTAMP(6),UTC_TIMESTAMP(6))',[$id,trim($name),$json]);
   else $this->db->executeStatement('UPDATE marketing_workflows SET name=?,graph=?,version=version+1,updated_at=UTC_TIMESTAMP(6) WHERE id=?',[trim($name),$json,$id]);
   return $this->row($this->db->fetchAssociative('SELECT * FROM marketing_workflows WHERE id=?',[$id]));
  });
 }
}

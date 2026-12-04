<?php
declare(strict_types=1);
namespace App\Homepage\Infrastructure;
use Doctrine\DBAL\Connection;
final readonly class LayoutRepository {
 public function __construct(private Connection $db){}
 public function read():array {
  $row=$this->db->fetchAssociative('SELECT version,draft,published,published_at FROM homepage_layout WHERE id=1');
  if(!$row)throw new \RuntimeException('Layout missing');
  return ['version'=>(int)$row['version'],'draft'=>json_decode($row['draft'],true,32,JSON_THROW_ON_ERROR),'published'=>$row['published']===null?null:json_decode($row['published'],true,32,JSON_THROW_ON_ERROR),'published_at'=>$row['published_at']];
 }
 public function save(int $version,array $layout):bool {
  return $this->db->executeStatement('UPDATE homepage_layout SET draft=?,version=version+1 WHERE id=1 AND version=?',[json_encode($layout,JSON_THROW_ON_ERROR),$version])===1;
 }
 public function publish(int $version):bool {
  return $this->db->transactional(function()use($version):bool {
   if($this->db->executeStatement('UPDATE homepage_layout SET published=draft,published_at=UTC_TIMESTAMP(),version=version+1 WHERE id=1 AND version=?',[$version])!==1)return false;
   $this->db->insert('enterprise_outbox',['event_id'=>\Ramsey\Uuid\Uuid::uuid4()->toString(),'record_id'=>'00000000-0000-4000-8000-000000000001','version'=>$version+1,'status'=>'published','created_at'=>gmdate('Y-m-d H:i:s'),'available_at'=>gmdate('Y-m-d H:i:s')]);
   return true;
  });
 }
}

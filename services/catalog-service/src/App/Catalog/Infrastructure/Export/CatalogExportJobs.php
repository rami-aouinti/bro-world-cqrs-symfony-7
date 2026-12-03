<?php
declare(strict_types=1);
namespace App\Catalog\Infrastructure\Export;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use App\Catalog\Application\Export\CatalogExportCriteria;

final readonly class CatalogExportJobs
{
 public function __construct(private Connection $db){}
 public function create(string $owner,array $criteria):string{
  CatalogExportCriteria::query($criteria);
  $json=json_encode($criteria,JSON_THROW_ON_ERROR);
  if(strlen($json)>8192)throw new \InvalidArgumentException('Export criteria too large');
  // Serialize quota checks across workers using a named MySQL lock on this connection.
  $lock='catalog_export_'.substr($owner,0,45);
   if((int)$this->db->fetchOne('SELECT GET_LOCK(?, 2)',[$lock])!==1)throw new \RuntimeException('Export creation busy');
   try{return $this->db->transactional(function()use($owner,$json):string{
    if((int)$this->db->fetchOne("SELECT COUNT(*) FROM catalog_export_jobs WHERE owner_hash=? AND expires_at>UTC_TIMESTAMP()",[$owner])>=5)throw new \DomainException('Export quota reached');
    $id=Uuid::uuid4()->toString();
    $this->db->executeStatement("INSERT INTO catalog_export_jobs(id,owner_hash,criteria,status,created_at,expires_at) VALUES(?,?,?,'pending',UTC_TIMESTAMP(),DATE_ADD(UTC_TIMESTAMP(),INTERVAL 24 HOUR))",[$id,$owner,$json]);
    return $id;
   });}finally{$this->db->fetchOne('SELECT RELEASE_LOCK(?)',[$lock]);}
 }
 public function list(string $owner):array{return $this->db->fetchAllAssociative("SELECT id,status,processed,created_at,expires_at FROM catalog_export_jobs WHERE owner_hash=? AND expires_at>UTC_TIMESTAMP() ORDER BY created_at DESC LIMIT 20",[$owner]);}
 public function status(string $id,string $owner):array|false{return $this->db->fetchAssociative("SELECT id,status,processed,created_at,expires_at FROM catalog_export_jobs WHERE id=? AND owner_hash=? AND expires_at>UTC_TIMESTAMP()",[$id,$owner]);}
 public function download(string $id,string $owner):mixed{return $this->db->fetchOne("SELECT document FROM catalog_export_jobs WHERE id=? AND owner_hash=? AND status='completed' AND expires_at>UTC_TIMESTAMP()",[$id,$owner]);}
 public function claim():?array{
  $this->db->executeStatement("DELETE FROM catalog_export_jobs WHERE expires_at<=UTC_TIMESTAMP() LIMIT 50");
  $this->db->executeStatement("UPDATE catalog_export_jobs SET status='failed',lease_token=NULL,lease_until=NULL WHERE status='processing' AND lease_until<UTC_TIMESTAMP() AND attempt>=3");
  return $this->db->transactional(function():?array{
   $job=$this->db->fetchAssociative("SELECT id,criteria FROM catalog_export_jobs WHERE expires_at>UTC_TIMESTAMP() AND attempt<3 AND (status='pending' OR (status='processing' AND lease_until<UTC_TIMESTAMP())) ORDER BY created_at,id LIMIT 1 FOR UPDATE SKIP LOCKED");
   if(!$job)return null;
   $job['token']=Uuid::uuid4()->toString();
   $this->db->executeStatement("UPDATE catalog_export_jobs SET status='processing',attempt=attempt+1,processed=0,lease_token=?,lease_until=DATE_ADD(UTC_TIMESTAMP(),INTERVAL 2 MINUTE) WHERE id=?",[$job['token'],$job['id']]);
   return $job;
  });
 }
 public function progress(array $job,int $count):void{
  if($this->db->executeStatement("UPDATE catalog_export_jobs SET processed=?,lease_until=DATE_ADD(UTC_TIMESTAMP(),INTERVAL 2 MINUTE) WHERE id=? AND lease_token=? AND expires_at>UTC_TIMESTAMP()",[$count,$job['id'],$job['token']])!==1)throw new \RuntimeException('Export lease lost');
 }
 public function complete(array $job,int $count,string $bytes):void{
  if($this->db->executeStatement("UPDATE catalog_export_jobs SET status='completed',processed=?,document=?,lease_token=NULL,lease_until=NULL WHERE id=? AND lease_token=? AND expires_at>UTC_TIMESTAMP()",[$count,$bytes,$job['id'],$job['token']],[\Doctrine\DBAL\ParameterType::INTEGER,\Doctrine\DBAL\ParameterType::LARGE_OBJECT,\Doctrine\DBAL\ParameterType::STRING,\Doctrine\DBAL\ParameterType::STRING])!==1)throw new \RuntimeException('Export lease lost');
 }
 public function fail(array $job):void{
  $this->db->executeStatement("UPDATE catalog_export_jobs SET status=IF(attempt>=3,'failed','pending'),lease_token=NULL,lease_until=NULL WHERE id=? AND lease_token=?",[$job['id'],$job['token']]);
 }
}

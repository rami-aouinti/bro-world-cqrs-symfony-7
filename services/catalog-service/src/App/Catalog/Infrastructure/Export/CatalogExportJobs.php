<?php
declare(strict_types=1);
namespace App\Catalog\Infrastructure\Export;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
use App\Catalog\Application\Export\CatalogExportCriteria;

final class CatalogExportJobs
{
 private const MAINTENANCE_INTERVAL_NS = 60_000_000_000;
 private ?int $nextMaintenanceAt = null;

 public function __construct(private readonly Connection $db,private readonly S3CatalogExportStorage $storage,private readonly \Psr\Log\LoggerInterface $logger){}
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
 public function download(string $id,string $owner):mixed{
  $row=$this->db->fetchAssociative("SELECT storage_backend,document FROM catalog_export_jobs WHERE id=? AND owner_hash=? AND status='completed' AND expires_at>UTC_TIMESTAMP()",[$id,$owner]);
  if(!$row)return false;
  return $row['storage_backend']==='s3'?$this->storage->get($id):$row['document'];
 }
 private function cleanupExpired():void{
  $ids=$this->db->fetchFirstColumn("SELECT id FROM catalog_export_jobs WHERE expires_at<=UTC_TIMESTAMP() ORDER BY expires_at LIMIT 50");
  foreach($ids as $id){
   try{$this->db->transactional(function()use($id):void{
    $row=$this->db->fetchAssociative("SELECT id,storage_backend FROM catalog_export_jobs WHERE id=? AND expires_at<=UTC_TIMESTAMP() FOR UPDATE SKIP LOCKED",[$id]);
    if(!$row)return;
    // Delete even incomplete S3 jobs: an upload may have succeeded before a crash.
    if($row['storage_backend']==='s3')$this->storage->delete($id);
    $this->db->executeStatement("DELETE FROM catalog_export_jobs WHERE id=?",[$id]);
   });}catch(\Throwable $e){$this->logger->warning('Export cleanup will retry',['job_id'=>$id,'exception_class'=>$e::class]);}
  }
 }
 private function maintainIfDue(): void
 {
  if($this->nextMaintenanceAt !== null && hrtime(true) < $this->nextMaintenanceAt)return;
  $this->cleanupExpired();
  $this->db->executeStatement("UPDATE catalog_export_jobs SET status='failed',lease_token=NULL,lease_until=NULL WHERE status='processing' AND lease_until<UTC_TIMESTAMP() AND attempt>=3");
  // A monotonic, process-local deadline avoids wall-clock jumps and repeated
  // maintenance during a batch. Eligible jobs are still claimed on every call.
  $this->nextMaintenanceAt=hrtime(true)+self::MAINTENANCE_INTERVAL_NS;
 }

 public function claim():?array{
  $this->maintainIfDue();
  return $this->db->transactional(function():?array{
   $job=$this->db->fetchAssociative("SELECT id,criteria FROM catalog_export_jobs WHERE expires_at>UTC_TIMESTAMP() AND attempt<3 AND (status='pending' OR (status='processing' AND lease_until<UTC_TIMESTAMP())) ORDER BY created_at,id LIMIT 1 FOR UPDATE SKIP LOCKED");
   if(!$job)return null;
   $job['token']=Uuid::uuid4()->toString();
   $this->db->executeStatement("UPDATE catalog_export_jobs SET status='processing',attempt=attempt+1,processed=0,storage_backend='s3',lease_token=?,lease_until=DATE_ADD(UTC_TIMESTAMP(),INTERVAL 2 MINUTE) WHERE id=?",[$job['token'],$job['id']]);
   return $job;
  });
 }
 public function progress(array $job,int $count):void{
  $updated=$this->db->executeStatement("UPDATE catalog_export_jobs SET processed=?,lease_until=DATE_ADD(UTC_TIMESTAMP(),INTERVAL 2 MINUTE) WHERE id=? AND lease_token=? AND status='processing' AND lease_until>UTC_TIMESTAMP() AND expires_at>UTC_TIMESTAMP()",[$count,$job['id'],$job['token']]);
  if(!$updated&&!$this->db->fetchOne("SELECT id FROM catalog_export_jobs WHERE id=? AND lease_token=? AND status='processing' AND lease_until>UTC_TIMESTAMP() AND expires_at>UTC_TIMESTAMP()",[$job['id'],$job['token']]))throw new ExportLeaseLost('Export lease lost');
 }
 public function complete(array $job,int $count,string $bytes):void{
  // Lock the row through the bounded upload so an expired lease cannot overwrite
  // a newer attempt's object. The S3 flag was persisted at claim time.
  $this->db->transactional(function()use($job,$count,$bytes):void{
   $id=$this->db->fetchOne("SELECT id FROM catalog_export_jobs WHERE id=? AND lease_token=? AND status='processing' AND lease_until>UTC_TIMESTAMP() AND expires_at>UTC_TIMESTAMP() FOR UPDATE",[$job['id'],$job['token']]);
   if(!$id)throw new ExportLeaseLost('Export lease lost');
   $this->storage->put($id,$bytes);
   $this->db->executeStatement("UPDATE catalog_export_jobs SET status='completed',processed=?,document=NULL,storage_backend='s3',lease_token=NULL,lease_until=NULL WHERE id=? AND lease_token=?",[$count,$id,$job['token']]);
  });
 }
 public function fail(array $job,bool $permanent=false):void{
  $status=$permanent?"'failed'":"IF(attempt>=3,'failed','pending')";
  $this->db->executeStatement("UPDATE catalog_export_jobs SET status=$status,lease_token=NULL,lease_until=NULL WHERE id=? AND lease_token=? AND status='processing' AND lease_until>UTC_TIMESTAMP() AND expires_at>UTC_TIMESTAMP()",[$job['id'],$job['token']]);
 }
}

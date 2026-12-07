<?php
declare(strict_types=1);
namespace App\Catalog\Application\Media;
use App\Catalog\Infrastructure\Storage\S3MediaStorage;
use App\Catalog\Application\Worker\PermanentJobFailure;
use App\Catalog\Infrastructure\Monitoring\CatalogWorkerMetrics;
use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
final readonly class ProcessMedia {
 public function __construct(private Connection $db,private S3MediaStorage $storage,private ImageProcessor $processor,private LoggerInterface $logger,private ?CatalogWorkerMetrics $metrics=null){}
 public function next():bool{
  // Named lock also used by uploads and deletes; a crashed worker releases it with its connection.
  $candidate=$this->db->fetchAssociative("SELECT id,product_id FROM catalog_media WHERE status='ready' AND processing_status IN ('pending','processing') ORDER BY created_at,id LIMIT 1");
  if(!$candidate)return false;
  $lock='media:'.$candidate['product_id'];if(!$this->db->fetchOne('SELECT GET_LOCK(?,0)',[$lock]))return false;
  try{
   $row=$this->db->fetchAssociative("SELECT * FROM catalog_media WHERE id=? AND status='ready' AND processing_status IN ('pending','processing')",[$candidate['id']]);if(!$row)return false;
   if((int)$row['processing_attempts']>=3){$this->db->update('catalog_media',['processing_status'=>'failed','processing_error'=>'Retry limit reached'],['id'=>$row['id']]);return true;}
   $this->db->executeStatement("UPDATE catalog_media SET processing_status='processing',processing_attempts=processing_attempts+1 WHERE id=?",[$row['id']]);
   try{
    $data=$this->storage->get($row['object_key']);if(strlen($data)!==(int)$row['bytes'])throw new \RuntimeException('Source length mismatch');
    $variants=[];
    foreach($this->processor->variants($data) as $name=>$v){
     $key=$row['object_key'].'/derived-'.$name.'.webp';$this->storage->put($key,$v['data'],'image/webp');
     $variants[]=['media_id'=>$row['id'],'size_name'=>$name,'object_key'=>$key,'width'=>$v['width'],'height'=>$v['height'],'bytes'=>strlen($v['data'])];
    }
    $this->db->transactional(function()use($row,$variants){$this->db->delete('catalog_media_variants',['media_id'=>$row['id']]);foreach($variants as $v)$this->db->insert('catalog_media_variants',$v);$this->db->update('catalog_media',['processing_status'=>'ready','processing_error'=>null],['id'=>$row['id']]);});
   }catch(\Exception $e){
    $permanent=$e instanceof PermanentJobFailure;
    $this->metrics?->jobFailure('media',$permanent?'permanent':'technical');
    $terminal=$permanent||(int)$row['processing_attempts']>=2;
    $this->logger->warning('Media processing failed',['media_id'=>$row['id'],'exception_class'=>$e::class,'failure_kind'=>$permanent?'permanent':'technical','terminal'=>$terminal,'attempt'=>(int)$row['processing_attempts']+1]);
    $this->db->update('catalog_media',['processing_status'=>$terminal?'failed':'pending','processing_error'=>$permanent?'Invalid source image':'Image processing failed'],['id'=>$row['id']]);
   }
   return true;
  }finally{$this->db->fetchOne('SELECT RELEASE_LOCK(?)',[$lock]);}
 }
 public function statistics():array{
  $counts=['pending'=>0,'processing'=>0,'ready'=>0,'failed'=>0];
  foreach($this->db->fetchAllAssociative("SELECT processing_status,COUNT(*) AS n FROM catalog_media WHERE status='ready' GROUP BY processing_status") as $r){if(array_key_exists($r['processing_status'],$counts))$counts[$r['processing_status']]=(int)$r['n'];}
  return ['jobs'=>$counts,'variants'=>(int)$this->db->fetchOne('SELECT COUNT(*) FROM catalog_media_variants'),'variant_bytes'=>(int)$this->db->fetchOne('SELECT COALESCE(SUM(bytes),0) FROM catalog_media_variants'),'incomplete_uploads'=>(int)$this->db->fetchOne("SELECT COUNT(*) FROM catalog_media WHERE status IN ('pending','deleting')")];
 }
 public function retry(string $product,string $id):void{
  $lock='media:'.$product;if(!$this->db->fetchOne('SELECT GET_LOCK(?,5)',[$lock]))throw new \RuntimeException('Media busy');
  try{if(!$this->db->executeStatement("UPDATE catalog_media SET processing_status='pending',processing_attempts=0,processing_error=NULL WHERE id=? AND product_id=? AND status='ready' AND processing_status='failed'",[$id,$product]))throw new \InvalidArgumentException('Only failed media can be retried');}finally{$this->db->fetchOne('SELECT RELEASE_LOCK(?)',[$lock]);}
 }
}

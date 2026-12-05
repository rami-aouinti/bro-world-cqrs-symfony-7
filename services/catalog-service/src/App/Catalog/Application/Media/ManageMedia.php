<?php
declare(strict_types=1);
namespace App\Catalog\Application\Media;
use App\Catalog\Infrastructure\Storage\S3MediaStorage;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
final readonly class ManageMedia {
 public function __construct(private Connection $db,private S3MediaStorage $storage){}
 private function product(string $id):void{if(!Uuid::isValid($id)||!$this->db->fetchOne('SELECT id FROM catalog_products WHERE id=?',[$id]))throw new \InvalidArgumentException('Unknown product');}
 public function list(string $id):array{
  $rows=$this->db->fetchAllAssociative("SELECT id,mime,bytes,width,height,alt_text,position,status,processing_status,processing_attempts,processing_error,source_media_id FROM catalog_media WHERE product_id=? ORDER BY position,id",[$id]);
  $variants=$this->db->fetchAllAssociative('SELECT v.media_id,v.size_name,v.width,v.height,v.bytes FROM catalog_media_variants v JOIN catalog_media m ON m.id=v.media_id WHERE m.product_id=? AND m.processing_status=\'ready\' ORDER BY v.width',[$id]);
  $byId=[];foreach($variants as $v){$byId[$v['media_id']][]=$v;}
  return array_map(static fn($r)=>$r+['variants'=>$byId[$r['id']]??[],'url'=>'/api/catalog/public/media/'.$r['id'],'preview_url'=>'/api/catalog/media/'.$id.'/'.$r['id'].'/file'],$rows);
 }
 public function urls(string $id):array{return array_map(static fn($r)=>'/api/catalog/public/media/'.$r['id'],$this->db->fetchAllAssociative("SELECT id FROM catalog_media WHERE product_id=? AND status='ready' ORDER BY position,id",[$id]));}
 public function responsive(string $id):array{
  $rows=$this->db->fetchAllAssociative("SELECT m.id,m.alt_text,v.size_name,v.width,v.height FROM catalog_media m JOIN catalog_media_variants v ON v.media_id=m.id WHERE m.product_id=? AND m.status='ready' AND m.processing_status='ready' ORDER BY v.width,v.height",[$id]);
  $out=[];foreach($rows as $r){$url='/api/catalog/public/media/'.$r['id'];$out[$url]['alt_text']=$r['alt_text'];$out[$url]['variants'][]=['url'=>$url.'?size='.$r['size_name'],'width'=>(int)$r['width'],'height'=>(int)$r['height']];}return $out;
 }
 public function upload(string $product,array $input):array{
  $this->product($product);$source=$input['source_media_id']??null;if($source!==null&&(!is_string($source)||!Uuid::isValid($source)))throw new \InvalidArgumentException('Invalid CMS media ID');$encoded=$input['data']??null;$alt=$input['alt_text']??'';$position=$input['position']??0;
  if(!is_string($encoded)||strlen($encoded)>1000000||!is_string($alt)||mb_strlen($alt)>255||!is_int($position)||$position<0||$position>1000)throw new \InvalidArgumentException('Invalid image metadata or size');
  $data=base64_decode($encoded,true);
  if($data===false||strlen($data)>750000||strlen($data)<12)throw new \InvalidArgumentException('Image maximum 750000 bytes');
  $info=@getimagesizefromstring($data);$mime=(new \finfo(FILEINFO_MIME_TYPE))->buffer($data);
  if(!$info||!in_array($mime,['image/jpeg','image/png','image/webp'],true)||$info['mime']!==$mime||$info[0]<1||$info[1]<1||$info[0]>4096||$info[1]>4096||$info[0]*$info[1]>12000000)throw new \InvalidArgumentException('JPEG, PNG or WebP only; maximum 4096 pixels per side and 12 megapixels');
  if(!$this->db->fetchOne('SELECT GET_LOCK(?,5)',['media:'.$product]))throw new \RuntimeException('Media busy');
  try{
   if($source!==null&&$this->db->fetchOne("SELECT id FROM catalog_media WHERE product_id=? AND source_media_id=? AND status='ready'",[$product,strtolower($source)]))return $this->list($product);
   if((int)$this->db->fetchOne('SELECT COUNT(*) FROM catalog_media WHERE product_id=?',[$product])>=20)throw new \InvalidArgumentException('Maximum 20 media per product');
   $id=Uuid::uuid4()->toString();$key=$product.'/'.$id;
   // Persist the intent before uploading. Failed/ambiguous uploads remain visible for cleanup.
   $this->db->insert('catalog_media',['id'=>$id,'product_id'=>$product,'object_key'=>$key,'source_media_id'=>$source===null?null:strtolower($source),'mime'=>$mime,'bytes'=>strlen($data),'width'=>$info[0],'height'=>$info[1],'alt_text'=>trim($alt),'position'=>$position,'status'=>'pending','created_at'=>gmdate('Y-m-d H:i:s')]);
   $this->storage->put($key,$data,$mime);
   $this->db->update('catalog_media',['status'=>'ready'],['id'=>$id]);return $this->list($product);
  }finally{$this->db->fetchOne('SELECT RELEASE_LOCK(?)',['media:'.$product]);}
 }
 public function sharedUsage(string $id):array{
  if(!Uuid::isValid($id))throw new \InvalidArgumentException('Invalid CMS media ID');
  $items=$this->db->fetchAllAssociative("SELECT DISTINCT product_id FROM catalog_media WHERE source_media_id=? AND status='ready' ORDER BY product_id LIMIT 100",[strtolower($id)]);
  $count=(int)$this->db->fetchOne("SELECT COUNT(DISTINCT product_id) FROM catalog_media WHERE source_media_id=? AND status='ready'",[strtolower($id)]);
  return ['count'=>$count,'product_ids'=>array_column($items,'product_id')];
 }
 public function update(string $product,string $id,array $in):array{
  $alt=$in['alt_text']??null;$position=$in['position']??null;
  if(!is_string($alt)||mb_strlen($alt)>255||!is_int($position)||$position<0||$position>1000)throw new \InvalidArgumentException('Invalid metadata');
  if(!$this->db->fetchOne("SELECT id FROM catalog_media WHERE id=? AND product_id=? AND status='ready'",[$id,$product]))throw new \InvalidArgumentException('Unknown media');
  $this->db->update('catalog_media',['alt_text'=>trim($alt),'position'=>$position],['id'=>$id,'product_id'=>$product,'status'=>'ready']);return $this->list($product);
 }
 public function remove(string $product,string $id):void{
  $this->product($product);
  if(!$this->db->fetchOne('SELECT GET_LOCK(?,5)',['media:'.$product]))throw new \RuntimeException('Media busy');
  try{$row=$this->db->fetchAssociative('SELECT object_key FROM catalog_media WHERE id=? AND product_id=?',[$id,$product]);if(!$row)return;
   $this->db->update('catalog_media',['status'=>'deleting'],['id'=>$id]);foreach(ImageProcessor::SIZES as $name=>$max)$this->storage->delete($row['object_key'].'/derived-'.$name.'.webp');$this->storage->delete($row['object_key']);$this->db->transactional(function()use($id){$this->db->delete('catalog_media_variants',['media_id'=>$id]);$this->db->delete('catalog_media',['id'=>$id]);});
  }finally{$this->db->fetchOne('SELECT RELEASE_LOCK(?)',['media:'.$product]);}
 }
 public function file(string $id,?string $product=null,?string $size=null):?array{
  if(!Uuid::isValid($id))return null;
  $sql="SELECT m.object_key,m.mime,m.bytes FROM catalog_media m JOIN catalog_products p ON p.id=m.product_id WHERE m.id=? AND m.status='ready'";
  $row=$this->db->fetchAssociative($sql.($product===null?" AND p.status='published'":" AND m.product_id=?"),$product===null?[$id]:[$id,$product]);
  if(!$row)return null;
  if($size!==null){if(!isset(ImageProcessor::SIZES[$size]))return null;$variant=$this->db->fetchAssociative("SELECT v.object_key,v.bytes FROM catalog_media_variants v JOIN catalog_media m ON m.id=v.media_id WHERE v.media_id=? AND v.size_name=? AND m.processing_status='ready'",[$id,$size]);if($variant)$row=$variant+['mime'=>'image/webp'];}
  $data=$this->storage->get($row['object_key']);if(strlen($data)!==(int)$row['bytes'])throw new \RuntimeException('Invalid stored media length');
  return ['mime'=>$row['mime'],'data'=>$data];
 }
}

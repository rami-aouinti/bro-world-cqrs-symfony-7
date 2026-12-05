<?php
declare(strict_types=1);
namespace App\Catalog\Application\Media;
use App\Catalog\Infrastructure\Storage\S3MediaStorage;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
final readonly class BannerMedia
{
 public function __construct(private Connection $db,private S3MediaStorage $storage){}
 public static function decode(mixed $encoded):array
 {
  if(!is_string($encoded)||strlen($encoded)>1000000)throw new \InvalidArgumentException('Image maximum 750000 bytes');
  $data=base64_decode($encoded,true);
  if($data===false||strlen($data)<12||strlen($data)>750000)throw new \InvalidArgumentException('Image maximum 750000 bytes');
  $info=@getimagesizefromstring($data);$mime=(new \finfo(FILEINFO_MIME_TYPE))->buffer($data);
  if(!$info||!in_array($mime,['image/jpeg','image/png','image/webp'],true)||$info['mime']!==$mime||$info[0]<1||$info[1]<1||$info[0]>4096||$info[1]>4096||$info[0]*$info[1]>12000000)throw new \InvalidArgumentException('JPEG, PNG or WebP only; maximum 4096 pixels per side and 12 megapixels');
  return ['data'=>$data,'mime'=>$mime,'width'=>$info[0],'height'=>$info[1]];
 }
 public function upload(array $input):array
 {
  $image=self::decode($input['data']??null);$id=Uuid::uuid4()->toString();$key='banners/'.$id;
  $this->db->insert('catalog_banner_media',['id'=>$id,'object_key'=>$key,'mime'=>$image['mime'],'bytes'=>strlen($image['data']),'width'=>$image['width'],'height'=>$image['height'],'created_at'=>gmdate('Y-m-d H:i:s'),'status'=>'pending']);
  $this->storage->put($key,$image['data'],$image['mime']);
  $this->db->update('catalog_banner_media',['status'=>'ready'],['id'=>$id]);
  return ['id'=>$id,'url'=>'/api/catalog/public/media/'.$id,'width'=>$image['width'],'height'=>$image['height']];
 }
 public function list(int $page=1,int $limit=24):array
 {
  $page=max(1,min(100000,$page));$limit=max(1,min(100,$limit));
  $total=(int)$this->db->fetchOne("SELECT COUNT(*) FROM catalog_banner_media WHERE status='ready'");
  $rows=$this->db->fetchAllAssociative("SELECT id,mime,bytes,width,height,created_at,status FROM catalog_banner_media WHERE status='ready' ORDER BY created_at DESC,id DESC LIMIT ".$limit." OFFSET ".(($page-1)*$limit));
  foreach($rows as &$row){$row['url']='/api/catalog/public/media/'.$row['id'];}
  unset($row);
  return ['items'=>$rows,'page'=>$page,'limit'=>$limit,'total'=>$total];
 }
 public function file(string $id):?array
 {
  if(!Uuid::isValid($id))return null;
  $row=$this->db->fetchAssociative("SELECT object_key,mime,bytes FROM catalog_banner_media WHERE id=? AND status='ready'",[$id]);
  if(!$row)return null;
  $data=$this->storage->get($row['object_key']);
  if(strlen($data)!==(int)$row['bytes'])throw new \RuntimeException('Invalid stored media length');
  return ['data'=>$data,'mime'=>$row['mime']];
 }
}

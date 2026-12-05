<?php
declare(strict_types=1);
namespace App\Blog\Application;
use App\Blog\Infrastructure\CmsMediaStorage;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
final readonly class CmsMediaLibrary {
 public function __construct(private Connection $db,private CmsMediaStorage $storage){}
 private function view(array $row):array {unset($row['object_key']);$row['url']='/api/blog/public/media/'.$row['id'];$row['thumbnail_url']=$row['url'].'/thumbnail/320';$row['variants']=array_combine(ImageThumbnail::WIDTHS,array_map(static fn(int $w)=>$row['url'].'/thumbnail/'.$w,ImageThumbnail::WIDTHS));return $row;}
 public function list(string $q,string $folder,int $page):array {
  $where=['1=1'];$params=[];
  if($q!==''){$where[]='(LOCATE(:q,filename)>0 OR LOCATE(:q,alt_text)>0)';$params['q']=$q;}
  if($folder!==''){$where[]='folder=:folder';$params['folder']=$folder;}
  $filter=implode(' AND ',$where);$page=max(1,min(1000,$page));$offset=($page-1)*24;
  $items=$this->db->fetchAllAssociative('SELECT * FROM cms_media WHERE '.$filter.' ORDER BY created_at DESC,id DESC LIMIT 24 OFFSET '.$offset,$params);
  return ['items'=>array_map($this->view(...),$items),'total'=>(int)$this->db->fetchOne('SELECT COUNT(*) FROM cms_media WHERE '.$filter,$params),'limit'=>24,'folders'=>$this->db->fetchFirstColumn('SELECT DISTINCT folder FROM cms_media ORDER BY folder')];
 }
 public function upload(array $input):array {
  $encoded=$input['data']??null;$name=$input['filename']??null;$alt=$input['alt_text']??null;$folder=$input['folder']??'Editorial';
  if(!is_string($encoded)||strlen($encoded)>1000000||!is_string($name)||!is_string($alt)||!is_string($folder))throw new \InvalidArgumentException('Invalid media input');
  $data=base64_decode($encoded,true);$name=trim(basename(str_replace('\\','/',$name)));$alt=trim($alt);$folder=trim($folder);
  if($data===false||strlen($data)<1||strlen($data)>750000||$name===''||mb_strlen($name)>255||$alt===''||mb_strlen($alt)>255||$folder===''||mb_strlen($folder)>120)throw new \InvalidArgumentException('Invalid media metadata or size');
  $info=@getimagesizefromstring($data);$mime=$info['mime']??'';$extensions=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
  if(!$info||!isset($extensions[$mime])||$info[0]<1||$info[1]<1||$info[0]>4096||$info[1]>4096||$info[0]*$info[1]>12000000)throw new \InvalidArgumentException('Invalid image format or dimensions');
  $hash=hash('sha256',$data);
  $existing=$this->db->fetchAssociative('SELECT * FROM cms_media WHERE content_hash=? AND folder=? AND alt_text=? LIMIT 1',[$hash,$folder,$alt]);
  if($existing)return $this->view($existing)+['reused'=>true];
  $id=Uuid::uuid4()->toString();$key=$id.'.'.$extensions[$mime];
  $row=['id'=>$id,'object_key'=>$key,'filename'=>$name,'alt_text'=>$alt,'folder'=>$folder,'mime'=>$mime,'bytes'=>strlen($data),'width'=>$info[0],'height'=>$info[1],'content_hash'=>$hash,'created_at'=>gmdate('Y-m-d H:i:s')];
  $this->storage->put($key,$data,$mime);
  try{$this->db->insert('cms_media',$row);}catch(\Throwable $e){try{$this->storage->delete($key);}catch(\Throwable){}throw $e;}
  foreach(ImageThumbnail::WIDTHS as $width){
   try{$thumb=ImageThumbnail::create($data,$width);if($thumb!==null)$this->storage->put($this->variantKey($id,$width),$thumb,'image/webp');}catch(\Throwable){}
  }
  return $this->view($row);
 }
 public function update(string $id,array $input):?array {
  $row=$this->db->fetchAssociative('SELECT * FROM cms_media WHERE id=?',[$id]);if(!$row)return null;
  $values=[];
  foreach(['filename'=>255,'alt_text'=>255,'folder'=>120] as $field=>$limit){
   $value=$input[$field]??null;if(!is_string($value)||trim($value)===''||mb_strlen(trim($value))>$limit)throw new \InvalidArgumentException('Invalid media metadata');
   $values[$field]=trim($value);
  }
  $this->db->update('cms_media',$values,['id'=>$id]);
  return $this->view(array_replace($row,$values));
 }
 public function usage(string $id):?array {
  if(!$this->db->fetchOne('SELECT 1 FROM cms_media WHERE id=?',[$id]))return null;
  $needle='/api/blog/public/media/'.$id;
  $pages=$this->db->fetchAllAssociative('SELECT DISTINCT page_id FROM blog_page_events WHERE LOCATE(?,CAST(snapshot AS CHAR))>0',[$needle]);
  return ['historical_page_ids'=>array_column($pages,'page_id'),'historical_count'=>count($pages),'deletion_allowed'=>false];
 }
 private function variantKey(string $id,int $width):string{return $id.'-v1-w'.$width.'.webp';}
 public function thumbnail(string $id,int $width):?array {
  if(!in_array($width,ImageThumbnail::WIDTHS,true))return null;
  $row=$this->db->fetchAssociative('SELECT object_key,mime FROM cms_media WHERE id=?',[$id]);if(!$row)return null;
  $key=$this->variantKey($id,$width);
  $cached=$this->storage->find($key);
  if($cached!==null)return ['data'=>$cached,'mime'=>'image/webp'];
  $original=$this->storage->get($row['object_key']);
  $thumbnail=ImageThumbnail::create($original,$width);
  if($thumbnail===null)return ['data'=>$original,'mime'=>$row['mime']];
  try{$this->storage->put($key,$thumbnail,'image/webp');}catch(\RuntimeException){}
  return ['data'=>$thumbnail,'mime'=>'image/webp'];
 }
 public function read(string $id):?array {
  $row=$this->db->fetchAssociative('SELECT * FROM cms_media WHERE id=?',[$id]);
  return $row?['data'=>$this->storage->get($row['object_key']),'mime'=>$row['mime']]:null;
 }
}

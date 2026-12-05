<?php
declare(strict_types=1);
namespace App\Blog\Infrastructure;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
final readonly class CmsTemplateRepository
{
 public function __construct(private Connection $db){}
 public static function validate(array $data):array{
  $out=[];
  foreach(['name'=>100,'category'=>80,'html'=>19000] as $key=>$limit){
   $v=$data[$key]??null;
   if(!is_string($v)||trim($v)===''||mb_strlen($v)>$limit)throw new \InvalidArgumentException('Invalid template '.$key);
   $out[$key]=trim($v);
  }
  return $out;
 }
 public function list(string $q,string $category,int $page):array{
  $page=max(1,min(1000,$page));$where='deleted_at IS NULL';$params=[];
  if($q!==''){$where.=' AND LOCATE(?,name)>0';$params[]=$q;}
  if($category!==''){$where.=' AND category=?';$params[]=$category;}
  return ['items'=>$this->db->fetchAllAssociative('SELECT id,name,category,html,version,updated_at FROM cms_templates WHERE '.$where.' ORDER BY updated_at DESC,id LIMIT 20 OFFSET '.(($page-1)*20),$params),'total'=>(int)$this->db->fetchOne('SELECT COUNT(*) FROM cms_templates WHERE '.$where,$params)];
 }
 public function save(?string $id,array $data):array{
  $values=self::validate($data);$now=gmdate('Y-m-d H:i:s');
  return $this->db->transactional(function()use($id,$values,$now,$data){
   if($id===null){$id=Uuid::uuid4()->toString();$version=1;$this->db->insert('cms_templates',$values+['id'=>$id,'version'=>$version,'updated_at'=>$now]);}
   else{
    $expected=$data['version']??null;if(!is_int($expected)||$expected<1)throw new \InvalidArgumentException('Invalid version');
    $version=$expected+1;
    if($this->db->executeStatement('UPDATE cms_templates SET name=?,category=?,html=?,version=?,updated_at=? WHERE id=? AND version=? AND deleted_at IS NULL',[$values['name'],$values['category'],$values['html'],$version,$now,$id,$expected])!==1)throw new \DomainException('Template version conflict or missing template');
   }
   $this->db->insert('cms_template_versions',$values+['template_id'=>$id,'version'=>$version,'created_at'=>$now]);
   return $values+['id'=>$id,'version'=>$version,'updated_at'=>$now];
  });
 }
 public function delete(string $id,int $version):void{
  if($version<1)throw new \InvalidArgumentException('Invalid version');
  if($this->db->executeStatement('UPDATE cms_templates SET deleted_at=?,version=version+1 WHERE id=? AND version=? AND deleted_at IS NULL',[gmdate('Y-m-d H:i:s'),$id,$version])!==1)throw new \DomainException('Template version conflict or missing template');
 }
 public function history(string $id):array{return ['items'=>$this->db->fetchAllAssociative('SELECT version,name,category,html,created_at FROM cms_template_versions WHERE template_id=? ORDER BY version DESC LIMIT 50',[$id])];}
}

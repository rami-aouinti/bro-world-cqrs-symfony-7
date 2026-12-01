<?php
declare(strict_types=1);
namespace App\Blog;
use Doctrine\DBAL\Connection;
use Ramsey\Uuid\Uuid;
final readonly class PageStore {
 public function __construct(private Connection $db){}
 public function pages(bool $public):array{
  return $this->db->fetchAllAssociative('SELECT '.($public?'slug,category,title,position':'*').' FROM blog_pages'.($public?' WHERE published=1':'').' ORDER BY category,position,title,id LIMIT 500');
 }
 public function page(string $slug):?array{
  $row=$this->db->fetchAssociative('SELECT slug,category,title,description FROM blog_pages WHERE slug=? AND published=1',[$slug]);return $row?:null;
 }
 public function save(?string $id,array $in):array{
  $slug=$in['slug']??null;$title=$in['title']??null;$description=$in['description']??null;$category=$in['category']??null;$position=$in['position']??0;$published=$in['published']??false;
  if(!is_string($slug)||!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$slug)||strlen($slug)>120||!is_string($title)||trim($title)===''||mb_strlen($title)>180||!is_string($description)||mb_strlen($description)>20000||!in_array($category,['company','service','legal'],true)||!is_int($position)||$position<0||$position>10000||!is_bool($published))throw new \InvalidArgumentException('Invalid page fields');
  $row=['slug'=>$slug,'title'=>trim($title),'description'=>$description,'category'=>$category,'position'=>$position,'published'=>(int)$published,'updated_at'=>gmdate('Y-m-d H:i:s')];
  if($id===null){$id=Uuid::uuid4()->toString();$this->db->insert('blog_pages',['id'=>$id]+$row);}
  else{
   $version=$in['version']??null;if(!Uuid::isValid($id)||!is_int($version))throw new \InvalidArgumentException('Expected version required');
   if(!$this->db->update('blog_pages',$row+['version'=>$version+1],['id'=>$id,'version'=>$version]))throw new \DomainException('Page changed or not found');
  }
  return $this->db->fetchAssociative('SELECT * FROM blog_pages WHERE id=?',[$id]);
 }
 public function delete(string $id,int $version):void{if(!$this->db->delete('blog_pages',['id'=>$id,'version'=>$version]))throw new \DomainException('Page changed or not found');}
 public function footer():array{
  $r=$this->db->fetchAssociative('SELECT settings,version FROM blog_footer WHERE id=1');return ['settings'=>json_decode($r['settings'],true,512,JSON_THROW_ON_ERROR),'version'=>(int)$r['version']];
 }
 public function saveFooter(array $in):array{
  $settings=$in['settings']??null;$version=$in['version']??null;if(!is_array($settings)||!is_int($version))throw new \InvalidArgumentException('Invalid footer');
  $clean=[];
  foreach(['email','phone','hours','whatsapp','facebook','instagram','quality_title','quality_text','signature'] as $k){
   $v=$settings[$k]??'';if(!is_string($v)||mb_strlen($v)>($k==='quality_text'?2000:250))throw new \InvalidArgumentException('Invalid '.$k);$v=trim($v);
   if($v!==''&&$k==='email'&&!filter_var($v,FILTER_VALIDATE_EMAIL))throw new \InvalidArgumentException('Invalid email');
   if($v!==''&&in_array($k,['phone','whatsapp'],true)&&!preg_match('/^\+[1-9][0-9]{6,14}$/D',$v))throw new \InvalidArgumentException('Use international phone format');
   if($v!==''&&in_array($k,['facebook','instagram'],true)){ $u=parse_url($v);if(!is_array($u)||($u['scheme']??'')!=='https'||!in_array(strtolower($u['host']??''),[$k.'.com','www.'.$k.'.com'],true)||isset($u['user'])||isset($u['pass']))throw new \InvalidArgumentException('Invalid social URL');}
   $clean[$k]=$v;
  }
  foreach(['payments'=>['Visa','Mastercard','PayPal','Stripe','Klarna','Vorkasse','Rechnung','Nachnahme'],'shipping'=>['DHL','DHL Express','Packstation','UPS','DPD','Hermes','GLS']] as $k=>$allowed){$v=$settings[$k]??[];if(!is_array($v)||!array_is_list($v)||count($v)>count($allowed)||array_diff($v,$allowed))throw new \InvalidArgumentException('Invalid '.$k);$clean[$k]=array_values(array_unique($v));}
  if(!$this->db->update('blog_footer',['settings'=>json_encode($clean,JSON_THROW_ON_ERROR),'version'=>$version+1],['id'=>1,'version'=>$version]))throw new \DomainException('Footer changed; refresh');
  return $this->footer();
 }
}

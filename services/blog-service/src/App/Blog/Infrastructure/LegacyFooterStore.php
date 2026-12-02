<?php
declare(strict_types=1);
namespace App\Blog\Infrastructure;
use Doctrine\DBAL\Connection;
final readonly class LegacyFooterStore {
 public function __construct(private Connection $db){}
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

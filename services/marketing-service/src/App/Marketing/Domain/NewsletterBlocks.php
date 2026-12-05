<?php
declare(strict_types=1);
namespace App\Marketing\Domain;
final class NewsletterBlocks {
 public static function validate(mixed $blocks):array {
  if(!is_array($blocks)||!array_is_list($blocks)||count($blocks)>20)throw new \InvalidArgumentException('Invalid email blocks');
  $out=[];
  foreach($blocks as $block){
   if(!is_array($block))throw new \InvalidArgumentException('Invalid block');
   $type=$block['type']??null;
   if(!in_array($type,['heading','text','image','button','divider'],true))throw new \InvalidArgumentException('Invalid block type');
   $entry=['type'=>$type];
   if($type!=='divider'){
    $text=$block['text']??null;
    if(!is_string($text)||trim($text)===''||mb_strlen($text)>($type==='text'?2000:160))throw new \InvalidArgumentException('Invalid block text');
    $entry['text']=trim($text);
   }
   if(in_array($type,['image','button'],true)){
    $url=$block['url']??null;
    if(!is_string($url)||strlen($url)>1024||!filter_var($url,FILTER_VALIDATE_URL)||parse_url($url,PHP_URL_SCHEME)!=='https'||parse_url($url,PHP_URL_USER)!==null||preg_match('/[\x00-\x20]/',$url))throw new \InvalidArgumentException('HTTPS URL required');
    $entry['url']=$url;
   }
   $out[]=$entry;
  }
  return $out;
 }
 public static function plain(array $blocks):string {
  $parts=[];foreach(self::validate($blocks) as $b){if($b['type']!=='divider')$parts[]=$b['text'].(isset($b['url'])?' '.$b['url']:'');}
  return implode("\n\n",$parts);
 }
 public static function render(array $blocks,string $locale,string $footer='',string $unsubscribeUrl=''):string {
  $e=static fn(string $s):string=>htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
  $html='<html><body style="margin:0;background:#f3f4f6"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center"><table role="presentation" width="100%" style="max-width:600px;background:#ffffff;color:#172033;font-family:Arial,sans-serif" cellpadding="24" dir="'.($locale==='ar'?'rtl':'ltr').'">';
  foreach(self::validate($blocks) as $b){
   $text=$e($b['text']??'');$url=$e($b['url']??'');
   $content=match($b['type']){
    'heading'=>'<h2 style="margin:0;font-size:26px">'.$text.'</h2>',
    'text'=>'<p style="margin:0;line-height:1.6">'.nl2br($text).'</p>',
    'image'=>'<img width="552" style="display:block;width:100%;max-width:552px;height:auto" src="'.$url.'" alt="'.$text.'">',
    'button'=>'<a style="display:inline-block;background:#172033;color:#ffffff;padding:14px 24px;text-decoration:none;border-radius:6px" href="'.$url.'">'.$text.'</a>',
    'divider'=>'<hr style="border:0;border-top:1px solid #dddddd">'
   };$html.='<tr><td>'.$content.'</td></tr>';
  }
  if($footer!=='')$html.='<tr><td style="font-size:12px">'.nl2br($e($footer)).'</td></tr>';
  if($unsubscribeUrl!==''){
   if(!filter_var($unsubscribeUrl,FILTER_VALIDATE_URL)||parse_url($unsubscribeUrl,PHP_URL_SCHEME)!=='https')throw new \InvalidArgumentException('Invalid unsubscribe URL');
   $label=match($locale){'de'=>'Abmelden','fr'=>'Se désinscrire','ar'=>'إلغاء الاشتراك',default=>'Unsubscribe'};
   $html.='<tr><td style="font-size:12px"><a href="'.$e($unsubscribeUrl).'">'.$e($label).'</a></td></tr>';
  }
  return $html.'</table></td></tr></table></body></html>';
 }
}

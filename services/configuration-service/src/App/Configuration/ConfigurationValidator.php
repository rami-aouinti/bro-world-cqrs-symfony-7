<?php
declare(strict_types=1);
namespace App\Configuration;
final class ConfigurationValidator {
 public const DEFAULTS = '{"shopTitle":"Bro World","shopDescription":"Entdecke unseren Shop und erfahre mehr über unser Projekt.","facebookUrl":"","instagramUrl":"","phone":"","email":"","whatsappNumber":"","street":"","postalCode":"","city":"","country":"","openingHours":"","logo":"","favicon":"","signature":"","theme":"midnight","themes":{"midnight":{"primary":"#152235","secondary":"#344457","accent":"#3156d3"},"emerald":{"primary":"#064e3b","secondary":"#047857","accent":"#047857"},"graphite":{"primary":"#18181b","secondary":"#3f3f46","accent":"#52525b"},"royal":{"primary":"#172554","secondary":"#1d4ed8","accent":"#1d4ed8"},"bronze":{"primary":"#292524","secondary":"#57534e","accent":"#8a6333"}}}';
 public function validate(array $input):array{
  $defaults=json_decode(self::DEFAULTS,true,512,JSON_THROW_ON_ERROR);$out=[];
  foreach($defaults as $key=>$default){
   if($key==='themes')continue;
   $value=$input[$key]??null;
   if(!is_string($value)||mb_strlen($value)>($key==='shopDescription'?2000:(in_array($key,['logo','favicon'],true)?2048:250)))throw new \InvalidArgumentException('Invalid '.$key);
   $value=trim($value);
   if($key==='shopTitle'&&$value==='')throw new \InvalidArgumentException('Shop title required');
   if($value!==''&&$key==='email'&&!filter_var($value,FILTER_VALIDATE_EMAIL))throw new \InvalidArgumentException('Invalid email');
   if($value!==''&&in_array($key,['phone','whatsappNumber'],true)&&!preg_match('/^\+[1-9][0-9]{6,14}$/D',$value))throw new \InvalidArgumentException('Use international phone format');
   if($value!==''&&in_array($key,['logo','favicon','facebookUrl','instagramUrl'],true)){
    $url=parse_url($value);if(!filter_var($value,FILTER_VALIDATE_URL)||!is_array($url)||($url['scheme']??'')!=='https'||empty($url['host'])||isset($url['user'])||isset($url['pass']))throw new \InvalidArgumentException('HTTPS URL required for '.$key);
    if(in_array($key,['facebookUrl','instagramUrl'],true)){ $host=$key==='facebookUrl'?'facebook.com':'instagram.com';if(!in_array(strtolower($url['host']),[$host,'www.'.$host],true))throw new \InvalidArgumentException('Invalid social URL');}
   }
   $out[$key]=$value;
  }
  if(!isset($defaults['themes'][$out['theme']]))throw new \InvalidArgumentException('Unknown theme');
  $themes=$input['themes']??null;if(!is_array($themes))throw new \InvalidArgumentException('Themes required');
  foreach($defaults['themes'] as $name=>$palette){foreach($palette as $key=>$default){$v=$themes[$name][$key]??null;if(!is_string($v)||!preg_match('/^#[0-9a-fA-F]{6}$/D',$v))throw new \InvalidArgumentException('Invalid color '.$name.'.'.$key);$out['themes'][$name][$key]=$v;}}
  return $out;
 }
}

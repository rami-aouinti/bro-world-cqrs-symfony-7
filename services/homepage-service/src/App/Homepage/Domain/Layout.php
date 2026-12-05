<?php
declare(strict_types=1);
namespace App\Homepage\Domain;
final class Layout {
 public const SECTIONS=['campaigns','featured','new_arrivals','best_sellers','favorites','comparisons','recent'];
 public static function validate(array $input):array {
  $slides=$input['slides']??null;$sections=$input['sections']??null;
  if(!is_array($slides)||!array_is_list($slides)||count($slides)>12||!is_array($sections)||!array_is_list($sections)||count($sections)>count(self::SECTIONS))throw new \InvalidArgumentException('Invalid layout');
  foreach($sections as $section)if(!is_string($section)||!in_array($section,self::SECTIONS,true))throw new \InvalidArgumentException('Unknown section');
  if(count(array_unique($sections))!==count($sections))throw new \InvalidArgumentException('Duplicate section');
  $result=[];
  foreach($slides as $slide){
   if(!is_array($slide))throw new \InvalidArgumentException('Invalid slide');
   $title=$slide['title']??null;$subtitle=$slide['subtitle']??'';$target=$slide['target']??'/catalog';$image=$slide['image']??'';
   if(!is_string($title)||trim($title)===''||strlen($title)>200||!is_string($subtitle)||strlen($subtitle)>500||!is_string($target)||strlen($target)>500||!preg_match('~^/catalog(?:\?[^\\r\\n]*)?$~D',$target)||!is_string($image)||strlen($image)>500||($image!==''&&!preg_match('~^/api/(?:catalog|blog)/public/media/[a-f0-9-]{36}$~iD',$image)))throw new \InvalidArgumentException('Invalid slide fields');
   $mobile=$slide['mobile_image']??'';
   if(!is_string($mobile)||($mobile!==''&&!preg_match('~^/api/(?:catalog|blog)/public/media/[a-f0-9-]{36}$~iD',$mobile)))throw new \InvalidArgumentException('Invalid mobile image');
   $start=self::date($slide['starts_at']??null);$end=self::date($slide['ends_at']??null);
   if($start!==null&&$end!==null&&$start>=$end)throw new \InvalidArgumentException('End must follow start');
   $active=$slide['active']??true;
   if(!is_bool($active))throw new \InvalidArgumentException('Invalid active flag');
   $translations=$slide['translations']??[];
   if(!is_array($translations))throw new \InvalidArgumentException('Invalid translations');
   $localized=[];
   foreach($translations as $locale=>$value){
    if(!in_array($locale,['en','fr','de','ar'],true)||!is_array($value))throw new \InvalidArgumentException('Invalid locale');
    $localized[$locale]=[];
    foreach(['title'=>200,'subtitle'=>500,'cta'=>100] as $key=>$limit){
     $text=$value[$key]??'';
     if(!is_string($text)||mb_strlen($text)>$limit)throw new \InvalidArgumentException('Invalid translated text');
     $localized[$locale][$key]=trim($text);
    }
   }
   $result[]=['title'=>trim($title),'subtitle'=>$subtitle,'target'=>$target,'image'=>$image,'mobile_image'=>$mobile,'starts_at'=>$start,'ends_at'=>$end,'active'=>$active,'translations'=>$localized];
  }
  return ['slides'=>$result,'sections'=>$sections];
 }
 private static function date(mixed $value):?string {
  if($value===null||$value==='')return null;
  if(!is_string($value)||!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/D',$value))throw new \InvalidArgumentException('Use UTC timestamps');
  $date=\DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i:s\\Z',$value,new \DateTimeZone('UTC'));
  if(!$date||$date->format('Y-m-d\\TH:i:s\\Z')!==$value)throw new \InvalidArgumentException('Invalid date');
  return $value;
 }
 public static function visibleSlides(array $slides,\DateTimeImmutable $now):array {
  $instant=$now->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\\TH:i:s\\Z');
  return array_values(array_filter($slides,static fn(array $s):bool=>($s['active']??true)&&(($s['starts_at']??null)===null||$s['starts_at']<=$instant)&&(($s['ends_at']??null)===null||$s['ends_at']>$instant)));
 }
}

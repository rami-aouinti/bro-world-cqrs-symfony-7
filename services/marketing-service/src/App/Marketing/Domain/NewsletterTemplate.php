<?php
declare(strict_types=1);
namespace App\Marketing\Domain;
final class NewsletterTemplate {
 public static function validate(array $input):array {
  $out=[];
  foreach(['name'=>120,'subject'=>180,'body'=>8000] as $key=>$max){
   $value=$input[$key]??null;
   if(!is_string($value)||trim($value)===''||mb_strlen($value)>$max||($key!=='body'&&preg_match('/[\r\n]/',$value)))throw new \InvalidArgumentException('Invalid template '.$key);
   $out[$key]=trim($value);
  }
  $out['locale']=$input['locale']??'en';
  if(!in_array($out['locale'],['en','de','fr','ar'],true))throw new \InvalidArgumentException('Invalid locale');
  $out['blocks']=NewsletterBlocks::validate($input['blocks']??[]);
  if($out['blocks']&&mb_strlen(NewsletterBlocks::plain($out['blocks']))>8000)throw new \InvalidArgumentException('Email blocks too long');
  return $out;
 }
 public static function schedule(mixed $value):string {
  if(!is_string($value)||!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/D',$value))throw new \InvalidArgumentException('Invalid schedule');
  $date=\DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z',$value,new \DateTimeZone('UTC'));
  if(!$date||$date->format('Y-m-d\TH:i:s\Z')!==$value||$date->getTimestamp()<=time())throw new \InvalidArgumentException('Schedule must be in the future');
  return $date->format('Y-m-d H:i:s');
 }
}

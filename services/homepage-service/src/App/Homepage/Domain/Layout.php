<?php
declare(strict_types=1);
namespace App\Homepage\Domain;
final class Layout {
 public const SECTIONS=['campaigns','featured','favorites','comparisons','recent'];
 public static function validate(array $input):array {
  $slides=$input['slides']??null;$sections=$input['sections']??null;
  if(!is_array($slides)||!array_is_list($slides)||count($slides)>12||!is_array($sections)||!array_is_list($sections)||count($sections)>count(self::SECTIONS))throw new \InvalidArgumentException('Invalid layout');
  foreach($sections as $section)if(!is_string($section)||!in_array($section,self::SECTIONS,true))throw new \InvalidArgumentException('Unknown section');
  if(count(array_unique($sections))!==count($sections))throw new \InvalidArgumentException('Duplicate section');
  $result=[];
  foreach($slides as $slide){
   if(!is_array($slide))throw new \InvalidArgumentException('Invalid slide');
   $title=$slide['title']??null;$subtitle=$slide['subtitle']??'';$target=$slide['target']??'/catalog';$image=$slide['image']??'';
   if(!is_string($title)||trim($title)===''||strlen($title)>200||!is_string($subtitle)||strlen($subtitle)>500||!is_string($target)||strlen($target)>500||!preg_match('~^/catalog(?:\?[^\\r\\n]*)?$~D',$target)||!is_string($image)||strlen($image)>500||($image!==''&&!preg_match('~^/api/catalog/public/media/[a-f0-9-]{36}$~iD',$image)))throw new \InvalidArgumentException('Invalid slide fields');
   $result[]=['title'=>trim($title),'subtitle'=>$subtitle,'target'=>$target,'image'=>$image];
  }
  return ['slides'=>$result,'sections'=>$sections];
 }
}

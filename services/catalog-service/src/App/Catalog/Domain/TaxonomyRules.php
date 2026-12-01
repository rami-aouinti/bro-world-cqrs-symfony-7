<?php
declare(strict_types=1);
namespace App\Catalog\Domain;
final class TaxonomyRules {
 public static function details(array $input,bool $category):array {
  $name=$input['name']??null;$slug=$input['slug']??null;$description=$input['description']??'';$active=$input['active']??true;$image=$input['image_url']??null;
  if(!is_string($name)||trim($name)===''||mb_strlen($name)>160||!is_string($slug)||strlen($slug)>160||!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$slug)||!is_string($description)||mb_strlen($description)>4000||!is_bool($active)||($image!==null&&(!is_string($image)||strlen($image)>1000||!filter_var($image,FILTER_VALIDATE_URL)||parse_url($image,PHP_URL_SCHEME)!=='https')))throw new \InvalidArgumentException('Invalid taxonomy fields');
  $row=['name'=>trim($name),'slug'=>$slug,'description'=>$description,'active'=>(int)$active,'image_url'=>$image];
  if($category){$position=$input['position']??0;$parent=$input['parent_id']??null;if(!is_int($position)||$position<0||$position>100000||($parent!==null&&(!is_string($parent)||!\Ramsey\Uuid\Uuid::isValid($parent))))throw new \InvalidArgumentException('Invalid parent or position');$row+=['parent_id'=>$parent,'position'=>$position];}
  return $row;
 }
}

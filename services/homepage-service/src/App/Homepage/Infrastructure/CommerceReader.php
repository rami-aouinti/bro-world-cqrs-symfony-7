<?php
declare(strict_types=1);
namespace App\Homepage\Infrastructure;
final readonly class CommerceReader {
 public function __construct(private string $base,private PublicCache $cache){}
 public function read(string $path):?array {
  $cached=$this->cache->get($path);
  if($cached!==null)return $cached;
  $context=stream_context_create(['http'=>['timeout'=>2,'follow_location'=>0,'header'=>"Accept: application/json\r\n"]]);
  $raw=@file_get_contents(rtrim($this->base,'/').$path,false,$context);
  if($raw===false)return null;
  $data=json_decode($raw,true);
  if(!is_array($data)||!is_array($data['items']??null))return null;
  $items=array_slice($data['items'],0,10);
  $this->cache->put($path,$items);
  return $items;
 }
}

<?php
declare(strict_types=1);
namespace App\Homepage\Infrastructure;
final readonly class CommerceReader {
 public function __construct(private string $base){}
 public function read(string $path):?array {
  $context=stream_context_create(['http'=>['timeout'=>2,'follow_location'=>0,'header'=>"Accept: application/json\r\n"]]);
  $raw=@file_get_contents(rtrim($this->base,'/').$path,false,$context);
  if($raw===false)return null;
  $data=json_decode($raw,true);
  return is_array($data)&&is_array($data['items']??null)?array_slice($data['items'],0,10):null;
 }
}

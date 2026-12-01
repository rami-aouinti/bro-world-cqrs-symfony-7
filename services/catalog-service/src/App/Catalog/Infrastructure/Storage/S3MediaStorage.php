<?php
declare(strict_types=1);
namespace App\Catalog\Infrastructure\Storage;
final class S3MediaStorage {
 private function request(string $method,string $key='',string $data='',string $mime='application/octet-stream'):array {
  $endpoint=rtrim((string)getenv('CATALOG_S3_ENDPOINT'),'/');$access=(string)getenv('CATALOG_S3_ACCESS_KEY');$secret=(string)getenv('CATALOG_S3_SECRET_KEY');
  if(!$endpoint||!$access||!$secret||!defined('CURLOPT_AWS_SIGV4'))throw new \RuntimeException('Media storage not configured');
  $path='/catalog-media'.($key!==''?'/'.$key:'');
  $ch=curl_init($endpoint.$path);
  $options=[CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>2,CURLOPT_TIMEOUT=>5,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_AWS_SIGV4=>'aws:amz:us-east-1:s3',CURLOPT_USERPWD=>$access.':'.$secret,CURLOPT_HTTPHEADER=>['Content-Type: '.$mime,'x-amz-content-sha256: '.hash('sha256',$data)]];
  if($method==='PUT')$options[CURLOPT_POSTFIELDS]=$data;
  if($method==='HEAD')$options[CURLOPT_NOBODY]=true;
  curl_setopt_array($ch,$options);$body=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);
  if($body===false)throw new \RuntimeException('Media storage unavailable');
  return [$status,$body];
 }
 public function put(string $key,string $data,string $mime):void{
  [$status,$body]=$this->request('PUT',$key,$data,$mime);
  if($status===404){[$created]=$this->request('PUT');if($created!==200&&$created!==409)throw new \RuntimeException('Cannot initialize media bucket');[$status]=$this->request('PUT',$key,$data,$mime);}
  if($status!==200){preg_match('~<Code>([A-Za-z0-9]+)</Code>~',$body,$matches);throw new \RuntimeException('Media upload failed: HTTP '.$status. (isset($matches[1])?' ('.$matches[1].')':''));}
 }
 public function get(string $key):string{
  [$status,$data]=$this->request('GET',$key);if($status!==200)throw new \RuntimeException('Media unavailable: HTTP '.$status);return $data;
 }
 public function delete(string $key):void{
  [$status]=$this->request('DELETE',$key);if(!in_array($status,[204,404],true))throw new \RuntimeException('Media deletion failed: HTTP '.$status);
 }
}

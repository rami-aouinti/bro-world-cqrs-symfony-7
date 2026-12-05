<?php
declare(strict_types=1);
namespace App\Blog\Infrastructure;
final class CmsMediaStorage {
 private function request(string $method,string $key='',string $data='',string $mime='application/octet-stream'):array {
  $endpoint=rtrim((string)getenv('CMS_S3_ENDPOINT'),'/');$access=(string)getenv('CMS_S3_ACCESS_KEY');$secret=(string)getenv('CMS_S3_SECRET_KEY');
  if(!$endpoint||!$access||!$secret||!defined('CURLOPT_AWS_SIGV4'))throw new \RuntimeException('CMS storage not configured');
  $ch=curl_init($endpoint.'/cms-media'.($key!==''?'/'.$key:''));
  $options=[CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>15,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_AWS_SIGV4=>'aws:amz:us-east-1:s3',CURLOPT_USERPWD=>$access.':'.$secret,CURLOPT_HTTPHEADER=>['Content-Type: '.$mime,'x-amz-content-sha256: '.hash('sha256',$data)]];
  if($method==='PUT')$options[CURLOPT_POSTFIELDS]=$data;
  curl_setopt_array($ch,$options);$body=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);
  if($body===false)throw new \RuntimeException('CMS storage unavailable');
  return [$status,$body];
 }
 public function put(string $key,string $data,string $mime):void {
  [$status]=$this->request('PUT',$key,$data,$mime);
  if($status===404){[$created]=$this->request('PUT');if(!in_array($created,[200,409],true))throw new \RuntimeException('CMS bucket unavailable');[$status]=$this->request('PUT',$key,$data,$mime);}
  if($status!==200)throw new \RuntimeException('CMS upload failed');
 }
 public function find(string $key):?string {[$status,$body]=$this->request('GET',$key);if($status===404)return null;if($status!==200)throw new \RuntimeException('CMS media unavailable');return $body;}
 public function get(string $key):string {[$status,$body]=$this->request('GET',$key);if($status!==200)throw new \RuntimeException('CMS media unavailable');return $body;}
 public function delete(string $key):void {[$status]=$this->request('DELETE',$key);if(!in_array($status,[204,404],true))throw new \RuntimeException('CMS cleanup failed');}
}

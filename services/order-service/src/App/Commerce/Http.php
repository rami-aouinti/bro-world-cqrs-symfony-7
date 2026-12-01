<?php
declare(strict_types=1);
namespace App\Commerce;
final class Http {
 public function call(string $url,string $method='GET',?array $body=null,?string $token=null,array $extra=[]):array {
  $c=curl_init($url);$headers=array_merge(['Accept: application/json'],$extra);
  if($token!==null)$headers[]='Authorization: Bearer '.$token;
  if($body!==null){$headers[]='Content-Type: application/json';curl_setopt($c,CURLOPT_POSTFIELDS,json_encode($body,JSON_THROW_ON_ERROR));}
  curl_setopt_array($c,[CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_HTTPHEADER=>$headers,CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT_MS=>1000,CURLOPT_TIMEOUT_MS=>3500,CURLOPT_FOLLOWLOCATION=>false]);
  $raw=curl_exec($c);$status=(int)curl_getinfo($c,CURLINFO_HTTP_CODE);curl_close($c);
  if(!is_string($raw)||$status<200||$status>=300)throw new \RuntimeException('Dependency HTTP '.$status);
  return $raw===''?[]:json_decode($raw,true,512,JSON_THROW_ON_ERROR);
 }
 public function machineToken():string {
  $c=curl_init('http://keycloak:8080/realms/bro-world/protocol/openid-connect/token');
  curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query(['grant_type'=>'client_credentials','client_id'=>'platform-cli','client_secret'=>getenv('PLATFORM_CLI_SECRET')]),CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT_MS=>1000,CURLOPT_TIMEOUT_MS=>3500]);
  $raw=curl_exec($c);$status=curl_getinfo($c,CURLINFO_HTTP_CODE);curl_close($c);
  if(!is_string($raw)||$status!==200)throw new \RuntimeException('Machine authentication unavailable');
  return json_decode($raw,true,512,JSON_THROW_ON_ERROR)['access_token'];
 }
}
